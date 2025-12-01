import sys
import numpy as np
import pandas as pd
import shap
import matplotlib.pyplot as plt
import pickle
import json
import traceback
from pathlib import Path

def generate_basic_insights(oil, coal, gas):
    """Fallback explanation when SHAP fails"""
    total = oil + coal + gas
    if total == 0:
        return {
            'success': False,
            'error': "All energy inputs are zero",
            'insights': {
                'coal_impact': 0,
                'oil_impact': 0,
                'gas_impact': 0,
                'dominant_fuel': 'none'
            }
        }
    
    return {
        'success': True,
        'insights': {
            'coal_impact': round((coal / total) * 100, 1),
            'oil_impact': round((oil / total) * 100, 1),
            'gas_impact': round((gas / total) * 100, 1),
            'dominant_fuel': max(
                ['oil', 'coal', 'gas'],
                key=lambda x: locals()[x]
            )
        }
    }

def generate_shap_explanation(oil, coal, gas, models_dir):
    """Generate SHAP-based explanation with visualization"""
    try:
        # Load model and create explainer
        with open(f"{models_dir}/explainer_model.pkl", "rb") as f:
            model = pickle.load(f)
        
        explainer = shap.TreeExplainer(model)
        input_data = pd.DataFrame([[oil, coal, gas]], 
                                columns=['oil', 'coal', 'gas'])
        
        # Calculate SHAP values
        shap_values = explainer.shap_values(input_data)
        abs_shap = np.abs(shap_values[0])
        total_impact = abs_shap.sum()
        
        # Create visualization
        plt.figure(figsize=(8, 4))
        shap.summary_plot(shap_values, input_data, plot_type="bar", show=False)
        plt.tight_layout()
        
        # Save image
        output_path = f"{models_dir}/../explanations/explanation_{oil}_{coal}_{gas}.png"
        plt.savefig(output_path, dpi=100, bbox_inches='tight')
        plt.close()
        
        return {
            'success': True,
            'image_path': output_path,
            'insights': {
                'coal_impact': float(abs_shap[1] / total_impact * 100),
                'oil_impact': float(abs_shap[0] / total_impact * 100),
                'gas_impact': float(abs_shap[2] / total_impact * 100),
                'dominant_fuel': ['oil', 'coal', 'gas'][np.argmax(abs_shap)]
            }
        }
        
    except Exception as e:
        return {
            'success': False,
            'error': f"SHAP explanation failed: {str(e)}",
            'traceback': traceback.format_exc()
        }

if __name__ == "__main__":
    try:
        if len(sys.argv) != 4:
            raise ValueError("Usage: python explain_prediction.py <oil> <coal> <gas>")
            
        oil = float(sys.argv[1])
        coal = float(sys.argv[2])
        gas = float(sys.argv[3])
        models_dir = "C:\\xampp\\htdocs\\fyp-dev-3\\model\\saved_models"
        
        # Create explanations directory if needed
        Path(f"{models_dir}/../explanations").mkdir(parents=True, exist_ok=True)
        
        # First try SHAP explanation
        result = generate_shap_explanation(oil, coal, gas, models_dir)
        
        # If SHAP fails, fall back to basic insights
        if not result['success']:
            basic_result = generate_basic_insights(oil, coal, gas)
            if basic_result['success']:
                result = {
                    'success': True,
                    'image_path': None,
                    'insights': basic_result['insights'],
                    'warning': "Using basic analysis (SHAP failed)"
                }
        
        print(json.dumps(result))
        
    except Exception as e:
        print(json.dumps({
            'success': False,
            'error': f"Script initialization failed: {str(e)}",
            'traceback': traceback.format_exc()
        }))