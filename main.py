from fastapi import FastAPI, HTTPException
from fastapi.middleware.cors import CORSMiddleware
from pydantic import BaseModel
import xgboost as xgb
import pickle
import numpy as np

# Initialize FastAPI app
app = FastAPI(title="Diabetes Prediction API")

# Allow your frontend to communicate with this API
app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"], # Change this to your frontend URL in production (e.g., "http://localhost:3000")
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)

# 1. Load Model and Scaler on startup
try:
    model = xgb.Booster()
    model.load_model("diabetes_xgboost_production.json")
    
    with open("scaler_production.pkl", "rb") as f:
        scaler = pickle.load(f)
except Exception as e:
    print(f"Error loading model or scaler: {e}")

# 2. Define the Expected Incoming Data (Matches your UI)
class PatientData(BaseModel):
    gender: str
    pregnancies: int
    glucose: float
    blood_pressure: float
    weight: float
    height: float
    skin_thickness_method: str
    skin_thickness: float = 0.0 # Default if automatic
    insulin: float
    family_history: str
    age: int

# 3. The Prediction Endpoint
@app.post("/predict")
async def predict_diabetes(data: PatientData):
    try:
        # A. Calculate BMI
        height_in_meters = data.height / 100
        bmi = data.weight / (height_in_meters ** 2)

        # B. Map Family History to Diabetes Pedigree Function (DPF)
        # Adjust these keys based on the exact dropdown options in your UI
        dpf_mapping = {
            "None": 0.15,
            "Parent": 0.50,
            "Sibling": 0.50,
            "Both Parents / Siblings": 0.85
        }
        # Default to the dataset median (0.47) if the option isn't found
        dpf = dpf_mapping.get(data.family_history, 0.47) 

        # C. Handle Skin Thickness
        skin_thick = data.skin_thickness
        if data.skin_thickness_method.lower() == "automatic":
            skin_thick = 29.0 # Median from the Pima dataset

        # D. Assemble the Feature Array in the EXACT order the model was trained
        # Order: Pregnancies, Glucose, BloodPressure, SkinThickness, Insulin, BMI, DPF, Age
        features = np.array([[
            data.pregnancies,
            data.glucose,
            data.blood_pressure,
            skin_thick,
            data.insulin,
            bmi,
            dpf,
            data.age
        ]])

        # E. Scale the Features
        features_scaled = scaler.transform(features)

        # F. Predict using XGBoost
        dmatrix = xgb.DMatrix(features_scaled)
        prediction_prob = model.predict(dmatrix)[0]
        
        # Determine result (Threshold of 0.5)
        has_diabetes = bool(prediction_prob > 0.5)

        return {
            "success": True,
            "prediction": "Diabetic" if has_diabetes else "Non-Diabetic",
            "probability": float(prediction_prob),
            "risk_score": f"{prediction_prob * 100:.1f}%"
        }

    except Exception as e:
        raise HTTPException(status_code=400, detail=str(e))

# Health check endpoint
@app.get("/")
def read_root():
    return {"status": "API is running"}

# Add this at the very bottom of main.py
if __name__ == "__main__":
    import uvicorn
    import os
    # Render provides the port dynamically via the PORT environment variable
    port = int(os.environ.get("PORT", 8000))
    uvicorn.run("main:app", host="0.0.0.0", port=port)