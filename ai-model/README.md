# Eye Health Assessment AI Model (XGBoost)

This directory contains the machine learning model and prediction service used to generate suggested actions for patient eye health reports. It replaces the old rule-based system in the PHP backend with a dynamic classification model.

---

## ── PROJECT STRUCTURE ───────────────────────────────────────────

- `train_model.py`: Script to train the XGBoost model using `eye_test_2000_users.csv`.
- `app.py`: Flask API server that serves predictions via HTTP.
- `eye_test_2000_users.csv`: Dataset containing patient test results and their historical suggested actions.
- `eye_xgb_model.pkl`: The trained XGBoost binary model.
- `label_encoder_*.pkl`: Encoders for categorical data mapping (age groups, actions).
- `requirements.txt`: Python dependencies.

---

## ── SETUP INSTRUCTIONS ───────────────────────────────────────────

### 1. Install Prerequisites (Mac OS)
XGBoost requires the OpenMP library. If you don't have it installed:
```bash
brew install libomp
```

### 2. Install Python Dependencies
```bash
pip3 install -r requirements.txt
```

### 3. Train the Model
Run the training script to generate/update the model files:
```bash
python3 train_model.py
```
*Note: This generates `eye_xgb_model.pkl` and the necessary label encoders.*

### 4. Start the Prediction Server
Run the Flask API so the PHP backend can communicate with it:
```bash
python3 app.py
```
*This server listens on **http://localhost:5001**.*

---

## ── API DOCUMENTATION ───────────────────────────────────────────

### **Endpoint:** `POST /predict`

**Request Body (JSON):**
```json
{
  "age_group": "60+",
  "eye_test_score": 85.5,
  "eye_test_score_2": 82.0,
  "game_score": 75.0,
  "right_eye_status": "Normal",
  "left_eye_status": "Mild Concern",
  "overall_risk": "Low"
}
```

**Response (JSON):**
```json
{
  "success": true,
  "suggested_action": "Maintain eye care routine",
  "confidence": "99.2%"
}
```

---

## ── PHP INTEGRATION ───────────────────────────────────────────

The PHP backend in `backend/generate_report.php` now includes a helper function `getAISuggestedAction($data)` that sends a POST request to this Flask server. 

- **If the AI server is running**: The report will show the XGBoost predicted action.
- **If the AI server is down**: The PHP code will automatically fallback to the original rule-based logic to ensure the system remains functional.
