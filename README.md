# OptoVision Eye Health Backend

This repository contains the backend services for the OptoVision eye health assessment platform. It consists of a PHP backend for data management and report generation, and an XGBoost-driven machine learning service for predictive eye health analysis.

---

## ── PROJECT STRUCTURE ───────────────────────────────────────────

- `/backend`: The core database-driven PHP application. 
- `/ai-model`: The XGBoost AI prediction service (Python/Flask). 
- `eye_test_2000_users.csv`: (Inside `/ai-model`) Historical data used for training.

---

## ── INTEGRATION OVERVIEW ───────────────────────────────────────────

The platform has been upgraded from a simple rule-based system to a dynamic machine learning model.

1. **PHP Core**: Manages patient profiles, test results, and final report formatting.
2. **XGBoost AI Service**: Specifically handles the generation of the "Suggested Action" in the eye reports. This model classifies patient test scores against 2,000 historical records to provide more accurate clinical recommendations than hardcoded rules.

For detailed setup instructions on the AI model, training, and running the prediction server, please see:
👉 **[/ai-model/README.md](./ai-model/README.md)**

---

## ── ARCHITECTURE DIAGRAM ───────────────────────────────────────────

1. **User** → **PHP Backend** (Submits Eye Test Results)
2. **PHP Backend** → **XGBoost AI Service** (POST request to `localhost:5001/predict`)
3. **XGBoost AI Service** → **PHP Backend** (Returns Predicted Suggestion + Confidence)
4. **PHP Backend** → **User** (Final Visual Report)
