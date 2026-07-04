#!/usr/bin/env python3
"""
Cardiovascular KNN pipeline — aligned with course notebooks:
- Data preparation (duplicates, invalid BP, BMI, age in years)
- train_test_split(test_size=0.4, random_state=42, stratify=y)
- StandardScaler (Z-score)
- KNeighborsClassifier with k in 1..27
"""
from __future__ import annotations

import argparse
import json
import sys
from pathlib import Path

import numpy as np
import pandas as pd
from sklearn.metrics import confusion_matrix
from sklearn.model_selection import train_test_split
from sklearn.neighbors import KNeighborsClassifier
from sklearn.preprocessing import StandardScaler
import joblib

MIN_ACCURACY = 0.70
LABEL = "cardio"
DROP_COLS = {"id"}
K_RANGE = range(1, 28)


def prepare_cardio(df: pd.DataFrame) -> tuple[pd.DataFrame, dict]:
    """Clean cardio dataset following data-prep best practices."""
    stats = {"raw_rows": len(df)}

    if LABEL not in df.columns:
        raise ValueError(f"Expected label column '{LABEL}' in CSV.")

    work = df.copy()

    for col in DROP_COLS:
        if col in work.columns:
            work = work.drop(columns=[col])

    if "age" in work.columns and "age_years" not in work.columns:
        work["age_years"] = (work["age"] / 365.25).round(1)
        work = work.drop(columns=["age"])

    if {"height", "weight"}.issubset(work.columns) and "bmi" not in work.columns:
        work["bmi"] = (work["weight"] / ((work["height"] / 100) ** 2)).round(2)

    before_bp = len(work)
    if {"ap_hi", "ap_lo"}.issubset(work.columns):
        work = work[work["ap_hi"] >= work["ap_lo"]]
        work = work[(work["ap_hi"] >= 80) & (work["ap_hi"] <= 250)]
        work = work[(work["ap_lo"] >= 40) & (work["ap_lo"] <= 150)]
    stats["removed_invalid_bp"] = before_bp - len(work)

    if "height" in work.columns:
        work = work[(work["height"] >= 100) & (work["height"] <= 220)]
    if "weight" in work.columns:
        work = work[(work["weight"] >= 30) & (work["weight"] <= 200)]

    before_dup = len(work)
    work = work.drop_duplicates()
    stats["removed_duplicates"] = before_dup - len(work)
    stats["clean_rows"] = len(work)

    if stats["clean_rows"] < 50:
        raise ValueError("Not enough rows after data preparation (need at least 50).")

    return work, stats


def train_pipeline(csv_path: str, fixed_k: int | None = None, max_rows: int = 12000) -> dict:
    df = pd.read_csv(csv_path)
    clean, prep_stats = prepare_cardio(df)

    if max_rows > 0 and len(clean) > max_rows:
        clean, _ = train_test_split(
            clean,
            train_size=max_rows,
            stratify=clean[LABEL],
            random_state=42,
        )
        prep_stats["sampled_rows"] = len(clean)
        prep_stats["max_rows"] = max_rows

    feature_cols = [c for c in clean.columns if c != LABEL]
    X = clean[feature_cols]
    y = clean[LABEL]

    X_train, X_test, y_train, y_test = train_test_split(
        X, y, test_size=0.4, random_state=42, stratify=y
    )

    scaler = StandardScaler()
    X_train_s = scaler.fit_transform(X_train)
    X_test_s = scaler.transform(X_test)

    k_candidates = [fixed_k] if fixed_k else list(K_RANGE)
    k_scores: list[dict] = []
    best_k = k_candidates[0]
    best_acc = -1.0
    best_model = None

    for k in k_candidates:
        if k < 1 or k >= len(X_train_s):
            continue
        knn = KNeighborsClassifier(n_neighbors=k)
        knn.fit(X_train_s, y_train)
        acc = float(knn.score(X_test_s, y_test))
        k_scores.append({"k": k, "accuracy": round(acc, 4), "accuracy_pct": round(acc * 100, 1)})
        meets = acc >= MIN_ACCURACY
        if best_model is None or (meets and best_acc < MIN_ACCURACY) or (
            (meets == (best_acc >= MIN_ACCURACY)) and acc > best_acc
        ):
            best_k = k
            best_acc = acc
            best_model = knn

    assert best_model is not None
    y_pred = best_model.predict(X_test_s)
    cm = confusion_matrix(y_test, y_pred, labels=sorted(y.unique()))
    labels = [int(x) for x in sorted(y.unique())]

    class_dist = {int(k): int(v) for k, v in y.value_counts().to_dict().items()}

    return {
        "prep_stats": prep_stats,
        "feature_names": feature_cols,
        "label_name": LABEL,
        "k": best_k,
        "accuracy": round(best_acc, 4),
        "accuracy_pct": round(best_acc * 100, 1),
        "meets_threshold": best_acc >= MIN_ACCURACY,
        "min_accuracy_pct": MIN_ACCURACY * 100,
        "train_size": int(len(X_train)),
        "test_size": int(len(X_test)),
        "row_count": prep_stats["clean_rows"],
        "k_scores": k_scores,
        "confusion": {"labels": labels, "matrix": cm.tolist()},
        "class_distribution": class_dist,
        "class_labels": {0: "No Cardio Disease", 1: "Cardio Disease Risk"},
        "model_bundle": {
            "knn": best_model,
            "scaler": scaler,
            "feature_names": feature_cols,
            "label_name": LABEL,
        },
    }


def predict_pipeline(model_path: str, sample: dict) -> dict:
    bundle = joblib.load(model_path)
    knn: KNeighborsClassifier = bundle["knn"]
    scaler: StandardScaler = bundle["scaler"]
    features: list[str] = bundle["feature_names"]

    row = []
    for name in features:
        if name not in sample:
            raise ValueError(f"Missing feature: {name}")
        row.append(float(sample[name]))

    X = scaler.transform([row])
    pred = int(knn.predict(X)[0])
    proba = knn.predict_proba(X)[0]
    confidence = float(max(proba) * 100)

    dists, idxs = knn.kneighbors(X, n_neighbors=min(knn.n_neighbors, knn._fit_X.shape[0]))
    neighbors = []
    for d, i in zip(dists[0], idxs[0]):
        neighbors.append({"label": int(knn._y[i]), "distance": round(float(d), 4)})

    labels = {0: "No Cardio Disease", 1: "Cardio Disease Risk"}
    return {
        "prediction": pred,
        "prediction_label": labels.get(pred, f"Class {pred}"),
        "confidence": round(confidence, 1),
        "neighbors": neighbors,
        "is_risk": pred == 1,
    }


def main() -> int:
    parser = argparse.ArgumentParser()
    sub = parser.add_subparsers(dest="cmd", required=True)

    p_train = sub.add_parser("train")
    p_train.add_argument("--csv", required=True)
    p_train.add_argument("--model-out", required=True)
    p_train.add_argument("--k", type=int, default=0)
    p_train.add_argument("--max-rows", type=int, default=12000)

    p_pred = sub.add_parser("predict")
    p_pred.add_argument("--model", required=True)
    p_pred.add_argument("--sample", required=True)

    args = parser.parse_args()

    try:
        if args.cmd == "train":
            result = train_pipeline(
                args.csv,
                fixed_k=args.k if args.k > 0 else None,
                max_rows=args.max_rows,
            )
            model_path = Path(args.model_out)
            model_path.parent.mkdir(parents=True, exist_ok=True)
            joblib.dump(result.pop("model_bundle"), model_path)

            print(json.dumps({"success": True, "data": result}, ensure_ascii=False))
            return 0

        if args.cmd == "predict":
            sample = json.loads(args.sample)
            out = predict_pipeline(args.model, sample)
            print(json.dumps({"success": True, "data": out}, ensure_ascii=False))
            return 0

    except Exception as exc:
        print(json.dumps({"success": False, "message": str(exc)}, ensure_ascii=False))
        return 1

    return 1


if __name__ == "__main__":
    sys.exit(main())
