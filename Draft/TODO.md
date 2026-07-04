# TODO.md

## Goal
Stop `patient/ai-imaging-analysis.php` “Analyze with AI” from failing with:
`Maximum execution time of 120 seconds exceeded`
without changing the page UI.

## Steps
1. Edit `includes/ai-api.php`:
   - Add action-specific time guard for `explain_imaging`.
   - Always return valid JSON error quickly.
2. Edit `includes/ai-functions.php`:
   - Shorten imaging prompts used by `generate_professional_imaging_analysis()`.
   - Add vision-call safety checks (e.g., huge image skip) + fallback strategy.
3. Edit `includes/lmstudio-functions.php` (if needed):
   - Reduce token/timeout used for vision so it finishes before PHP timeout.
4. Re-test:
   - Run “Analyze with AI” for the same imaging_id.
   - Confirm no PHP timeout; response returns JSON and renders.

