#!/usr/bin/env python3
"""Export sklearn cardio model to JSON for PHP prediction (no exec needed on server)."""
import json
from pathlib import Path
import joblib

ROOT = Path(__file__).resolve().parent
PKL = ROOT / 'models' / 'cardio_knn.pkl'
OUT = ROOT / 'models' / 'cardio_php.json'

bundle = joblib.load(PKL)
knn = bundle['knn']
scaler = bundle['scaler']

data = {
    'k': int(knn.n_neighbors),
    'feature_names': bundle['feature_names'],
    'label_name': bundle.get('label_name', 'cardio'),
    'scaler_mean': scaler.mean_.tolist(),
    'scaler_scale': scaler.scale_.tolist(),
    'X_train': knn._fit_X.tolist(),
    'y_train': [int(y) for y in knn._y],
}

OUT.write_text(json.dumps(data), encoding='utf-8')
print(f'Exported {len(data["X_train"])} training rows to {OUT}')
