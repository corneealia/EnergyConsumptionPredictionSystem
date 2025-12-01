import sys
import numpy as np
import pickle
from tensorflow.keras.models import load_model
import tensorflow.keras.losses

def forecast(models_dir, current_values, years, window_size=3):
    forecasts = {}

    for col in current_values.keys():
        # Load saved ARIMA model
        with open(f"{models_dir}/{col}_arima.pkl", "rb") as f:
            arima_model = pickle.load(f)

        # Load scaler
        with open(f"{models_dir}/{col}_scaler.pkl", "rb") as f:
            scaler = pickle.load(f)

        # Load LSTM model
        lstm_model = load_model(
            f"{models_dir}/{col}_lstm.h5",
            custom_objects={"mse": tensorflow.keras.losses.MeanSquaredError()}
        )

        # ARIMA forecast
        arima_forecast = arima_model.forecast(steps=years)

        # LSTM forecast
        scaled_val = scaler.transform(np.array(current_values[col]).reshape(-1, 1)).flatten()[0]
        lstm_input_seq = np.array([scaled_val] * window_size).reshape((1, window_size, 1))

        lstm_forecast_scaled = []
        for _ in range(years):
            pred_scaled = lstm_model.predict(lstm_input_seq, verbose=0)[0][0]
            lstm_forecast_scaled.append(pred_scaled)
            lstm_input_seq = np.append(lstm_input_seq[:, 1:, :], [[[pred_scaled]]], axis=1)

        lstm_forecast = scaler.inverse_transform(np.array(lstm_forecast_scaled).reshape(-1, 1)).flatten()

        # Hybrid forecast
        hybrid_forecast = (arima_forecast.values + lstm_forecast) / 2
        forecasts[col] = hybrid_forecast

    return forecasts

def main():
    if len(sys.argv) != 5:
        print("Usage: python predict_form_input.py <oil> <coal> <gas> <years>")
        sys.exit(1)

    oil = float(sys.argv[1])
    coal = float(sys.argv[2])
    gas = float(sys.argv[3])
    years = int(sys.argv[4])

    current_values = {
        'oil_consumption': oil,
        'coal_consumption': coal,
        'gas_consumption': gas
    }

    models_dir = "C:\\xampp\\htdocs\\fyp-dev-3\\model\\saved_models"

    forecasts = forecast(models_dir, current_values, years)

    # Output for PHP parsing
    order = ['oil_consumption', 'coal_consumption', 'gas_consumption']
    for fuel in order:
        values = forecasts[fuel]
        print(f"{fuel}: " + ", ".join([f"{v:.2f}" for v in values]))

if __name__ == "__main__":
    main()