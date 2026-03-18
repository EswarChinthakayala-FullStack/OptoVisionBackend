# ── 1. IMPORTS ────────────────────────────────────────────────────────────────
import pandas as pd
import numpy as np
from xgboost import XGBClassifier
from sklearn.model_selection import train_test_split
from sklearn.preprocessing import LabelEncoder
from sklearn.metrics import classification_report, confusion_matrix
import joblib

# ── 2. LOAD DATA ──────────────────────────────────────────────────────────────
df = pd.read_csv('eye_test_2000_users.csv')
df.columns = df.columns.str.strip()  # remove hidden spaces if any

print("Shape:", df.shape)
print("Columns:", df.columns.tolist())

# ── 3. ENCODE CATEGORICAL COLUMNS ─────────────────────────────────────────────
le_age    = LabelEncoder()
le_action = LabelEncoder()

df['Age_Group_enc']    = le_age.fit_transform(df['Age Group'])
df['Overall_Risk_enc'] = df['Overall Risk'].map({'Low': 0, 'Medium': 1, 'High': 2})
df['Right_Eye_enc']    = df['Right Eye'].map({'Normal': 0, 'Mild Concern': 1, 'Moderate': 2})
df['Left_Eye_enc']     = df['Left Eye'].map({'Normal': 0, 'Mild Concern': 1, 'Moderate': 2})

# Convert 'Std Right Eye' and 'Std Left Eye' to numeric, coercing errors and filling NaNs
df['Std Right Eye'] = pd.to_numeric(df['Std Right Eye'], errors='coerce').fillna(0)
df['Std Left Eye'] = pd.to_numeric(df['Std Left Eye'], errors='coerce').fillna(0)

# ── 4. DEFINE FEATURES & TARGET ───────────────────────────────────────────────
feature_cols = [
    'Age_Group_enc',
    'Eye Test Score',
    'Eye Test Score 2',
    'Game Score',
    'Right_Eye_enc',
    'Left_Eye_enc',
    'Std Right Eye',
    'Std Left Eye',
    'Overall_Risk_enc'
]

X = df[feature_cols]
y = le_action.fit_transform(df['Suggested Action'])

print("\nTarget classes:", le_action.classes_)

# ── 5. TRAIN / TEST SPLIT ─────────────────────────────────────────────────────
X_train, X_test, y_train, y_test = train_test_split(
    X, y,
    test_size=0.2,
    random_state=42,
    stratify=y       # keeps class balance in both splits
)

print(f"\nTrain size: {X_train.shape[0]} | Test size: {X_test.shape[0]}")

# ── 6. TRAIN XGBOOST ──────────────────────────────────────────────────────────
model = XGBClassifier(
    n_estimators=200,
    max_depth=5,
    learning_rate=0.1,
    subsample=0.8,
    colsample_bytree=0.8,
    objective='binary:logistic',  # Explicitly set for binary classification
    eval_metric='logloss',       # Appropriate metric for binary classification
    random_state=42
)

model.fit(
    X_train, y_train,
    eval_set=[(X_test, y_test)],
    verbose=False
)

print("\nTraining complete.")

# ── 7. EVALUATE ───────────────────────────────────────────────────────────────
y_pred = model.predict(X_test)

print("\n── Classification Report ──────────────────────────────")
print(classification_report(
    y_test, y_pred,
    target_names=le_action.classes_
))

print("── Confusion Matrix ───────────────────────────────────")
cm = confusion_matrix(y_test, y_pred)
cm_df = pd.DataFrame(
    cm,
    index=[f"Actual: {c}" for c in le_action.classes_],
    columns=[f"Pred: {c}" for c in le_action.classes_]
)
print(cm_df)

# ── 8. FEATURE IMPORTANCE ─────────────────────────────────────────────────────
print("\n── Feature Importance ─────────────────────────────────")
importance_df = pd.DataFrame({
    'Feature': feature_cols,
    'Importance': model.feature_importances_
}).sort_values('Importance', ascending=False)

print(importance_df.to_string(index=False))

# ── 9. SAVE MODEL ─────────────────────────────────────────────────────────────
joblib.dump(model,     'eye_xgb_model.pkl')
joblib.dump(le_action, 'label_encoder_action.pkl')
joblib.dump(le_age,    'label_encoder_age.pkl')

print("\nModel saved: eye_xgb_model.pkl")

# ── 10. PREDICT FUNCTION (use this in your backend) ───────────────────────────
def predict_action(patient: dict) -> str:
    """
    patient = {
        'Age Group'       : '60+',
        'Eye Test Score'  : 78,
        'Eye Test Score 2': 91,
        'Game Score'      : 77,
        'Right Eye'       : 'Mild Concern',
        'Left Eye'        : 'Mild Concern',
        'Std Right Eye'   : 0,
        'Std Left Eye'    : 0,
        'Overall Risk'    : 'Medium'
    }
    """
    enc = {
        'Age_Group_enc'   : le_age.transform([patient['Age Group']])[0],
        'Eye Test Score'  : patient['Eye Test Score'],
        'Eye Test Score 2': patient['Eye Test Score 2'],
        'Game Score'      : patient['Game Score'],
        'Right_Eye_enc'   : {'Normal': 0, 'Mild Concern': 1, 'Moderate': 2}[patient['Right Eye']],
        'Left_Eye_enc'    : {'Normal': 0, 'Mild Concern': 1, 'Moderate': 2}[patient['Left Eye']],
        'Std Right Eye'   : patient['Std Right Eye'],
        'Std Left Eye'    : patient['Std Left Eye'],
        'Overall_Risk_enc': {'Low': 0, 'Medium': 1, 'High': 2}[patient['Overall Risk']]
    }

    input_df = pd.DataFrame([enc])[feature_cols]
    pred     = model.predict(input_df)[0]
    proba    = model.predict_proba(input_df)[0]
    confidence = round(float(proba.max()) * 100, 1)

    return {
        'suggested_action': le_action.inverse_transform([pred])[0],
        'confidence'      : f"{confidence}%"
    }


# ── TEST THE PREDICT FUNCTION ─────────────────────────────────────────────────
sample_patient = {
    'Age Group'       : '60+',
    'Eye Test Score'  : 78,
    'Eye Test Score 2': 91,
    'Game Score'      : 77,
    'Right Eye'       : 'Mild Concern',
    'Left Eye'        : 'Mild Concern',
    'Std Right Eye'   : 0,
    'Std Left Eye'    : 0,
    'Overall Risk'    : 'Medium'
}

result = predict_action(sample_patient)
print(f"\nSample Prediction  : {result['suggested_action']}")
print(f"Confidence         : {result['confidence']}")