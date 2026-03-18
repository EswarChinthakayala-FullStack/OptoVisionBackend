from flask import Flask, request, jsonify
from flask_cors import CORS
import pandas as pd
import joblib
import os

app = Flask(__name__)
CORS(app)

# Load the model and encoders
MODEL_PATH = 'eye_xgb_model.pkl'
ACTION_ENCODER_PATH = 'label_encoder_action.pkl'
AGE_ENCODER_PATH = 'label_encoder_age.pkl'

model = None
le_action = None
le_age = None

def load_models():
    global model, le_action, le_age
    if os.path.exists(MODEL_PATH):
        model = joblib.load(MODEL_PATH)
        le_action = joblib.load(ACTION_ENCODER_PATH)
        le_age = joblib.load(AGE_ENCODER_PATH)
        return True
    return False

# Mapping for status categories as in training
STATUS_MAP = {
    'Normal': 0, 
    'Mild Concern': 1, 
    'Moderate': 2, 
    'Moderate Concern': 2, 
    'Severe Concern': 3,
    'Unknown': 0 
}

RISK_MAP = {'Low': 0, 'Medium': 1, 'High': 2}

@app.route('/predict', methods=['POST'])
def predict():
    if model is None:
        if not load_models():
            return jsonify({'error': 'Model files not found. Train the model first.'}), 500
    
    try:
        data = request.json
        # Expected structure:
        # {
        #   "age_group": "60+",
        #   "eye_test_score": 78,
        #   "eye_test_score_2": 91,
        #   "game_score": 77,
        #   "right_eye_status": "Mild Concern",
        #   "left_eye_status": "Mild Concern",
        #   "overall_risk": "Medium"
        # }
        
        # Preprocessing
        age_group = data.get('age_group', 'Unknown')
        # Handle unseen age group
        try:
            age_enc = le_age.transform([age_group])[0]
        except:
            age_enc = 0 # Default fallback
            
        enc_data = {
            'Age_Group_enc': age_enc,
            'Eye Test Score': float(data.get('eye_test_score', 0)),
            'Eye Test Score 2': float(data.get('eye_test_score_2', 0)),
            'Game Score': float(data.get('game_score', 0)),
            'Right_Eye_enc': STATUS_MAP.get(data.get('right_eye_status', 'Unknown'), 0),
            'Left_Eye_enc': STATUS_MAP.get(data.get('left_eye_status', 'Unknown'), 0),
            'Overall_Risk_enc': RISK_MAP.get(data.get('overall_risk', 'Medium'), 1)
        }
        
        # Correct column order as used in training
        feature_cols = [
            'Age_Group_enc',
            'Eye Test Score',
            'Eye Test Score 2',
            'Game Score',
            'Right_Eye_enc',
            'Left_Eye_enc',
            'Overall_Risk_enc'
        ]
        
        input_df = pd.DataFrame([enc_data])[feature_cols]
        
        # Prediction
        pred = model.predict(input_df)[0]
        proba = model.predict_proba(input_df)[0]
        confidence = round(float(proba.max()) * 100, 1)
        
        suggested_action = le_action.inverse_transform([pred])[0]
        
        return jsonify({
            'success': True,
            'suggested_action': suggested_action,
            'confidence': f"{confidence}%"
        })
        
    except Exception as e:
        return jsonify({'error': str(e)}), 400

@app.route('/health', methods=['GET'])
def health():
    status = "Model loaded" if model is not None or load_models() else "Model not loaded"
    return jsonify({'status': status})

if __name__ == '__main__':
    app.run(host='0.0.0.0', port=5001, debug=True)
