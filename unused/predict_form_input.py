import sys
import pandas as pd
import numpy as np
from statsmodels.tsa.arima.model import ARIMA
from sklearn.preprocessing import MinMaxScaler
from tensorflow.keras.models import Sequential
from tensorflow.keras.layers import LSTM, Dense
import os
os.environ['TF_CPP_MIN_LOG_LEVEL'] = '3'  # Suppress TF info/warning logs

import warnings
warnings.filterwarnings('ignore')  # Hide warnings


def create_sequences(data, window):
    X, y = [], []
    for j in range(window, len(data)):
        X.append(data[j-window:j])
        y.append(data[j])
    return np.array(X), np.array(y)

def train_models(df, fuel_columns, arima_orders, window_size=3, epochs=200):
    import matplotlib.pyplot as plt

    models = {}
    scalers = {}
    for col in fuel_columns:
        series = df[col]

        # Train ARIMA
        arima_model = ARIMA(series, order=arima_orders[col]).fit()

        # Prepare data for LSTM
        scaler = MinMaxScaler()
        scaled = scaler.fit_transform(series.values.reshape(-1,1))
        X, y = create_sequences(scaled, window_size)
        X = X.reshape((X.shape[0], X.shape[1], 1))

        # Train LSTM
        lstm_model = Sequential()
        lstm_model.add(LSTM(64, activation='relu', input_shape=(window_size,1)))
        lstm_model.add(Dense(1))
        lstm_model.compile(optimizer='adam', loss='mse')
        lstm_model.fit(X, y, epochs=epochs, verbose=0)

        models[col] = {'arima': arima_model, 'lstm': lstm_model}
        scalers[col] = scaler

        # --------- Plot Training Accuracy ---------
        # ARIMA fitted values
        arima_pred = arima_model.fittedvalues

        # LSTM predictions (inverse scale)
        lstm_pred_scaled = lstm_model.predict(X, verbose=0)
        lstm_pred = scaler.inverse_transform(lstm_pred_scaled).flatten()

        # Align ARIMA predictions with LSTM (skip first 'window_size' values)
        actual = series[window_size:].values
        arima_pred = arima_pred[-len(actual):]

        # Hybrid prediction: average of ARIMA + LSTM
        hybrid_pred = (arima_pred + lstm_pred) / 2

        # Plot actual vs predictions
        plt.figure(figsize=(10, 4))
        plt.plot(actual, label='Actual', color='black')
        plt.plot(arima_pred, label='ARIMA', linestyle='--')
        plt.plot(lstm_pred, label='LSTM', linestyle=':')
        plt.plot(hybrid_pred, label='Hybrid', color='blue')
        plt.title(f'Model Accuracy: {col}')
        plt.xlabel('Time Steps')
        plt.ylabel('Energy Consumption')
        plt.legend()
        plt.tight_layout()

        # Save plot to static folder
        plot_dir = 'C:/xampp/htdocs/fyp-dev-3/static/plots'
        os.makedirs(plot_dir, exist_ok=True)
        plt.savefig(f"{plot_dir}/{col}_training_accuracy.png")
        plt.close()
        # -----------------------------------------

    return models, scalers


def forecast_from_input(current_values, years, models, scalers, window_size=3):
    forecasts = {}
    for col, current_val in current_values.items():
        arima_model = models[col]['arima']
        lstm_model = models[col]['lstm']
        scaler = scalers[col]
        arima_forecast = arima_model.forecast(steps=years)
        scaled_val = scaler.transform(np.array(current_val).reshape(-1,1)).flatten()[0]
        lstm_input_seq = np.array([scaled_val]*window_size).reshape((1, window_size, 1))
        lstm_forecast_scaled = []
        for _ in range(years):
            pred_scaled = lstm_model.predict(lstm_input_seq, verbose=0)[0][0]
            lstm_forecast_scaled.append(pred_scaled)
            lstm_input_seq = np.append(lstm_input_seq[:,1:,:], [[[pred_scaled]]], axis=1)
        lstm_forecast = scaler.inverse_transform(np.array(lstm_forecast_scaled).reshape(-1,1)).flatten()
        hybrid_forecast = (arima_forecast.values + lstm_forecast) / 2
        forecasts[col] = hybrid_forecast
    return forecasts

def main():
    if len(sys.argv) != 5:
        print("Usage: python predict_from_input.py <oil> <coal> <gas> <years>")
        sys.exit(1)

    oil = float(sys.argv[1])
    coal = float(sys.argv[2])
    gas = float(sys.argv[3])
    years = int(sys.argv[4])

    df = pd.read_csv("C:\\xampp\\htdocs\\fyp-dev-3\\model\\MY_EnergyCons.csv")
    df['year'] = pd.to_datetime(df['year'], format='%Y')
    df.set_index('year', inplace=True)

    fuel_columns = ['coal_consumption', 'gas_consumption', 'oil_consumption']
    arima_orders = {
        'coal_consumption': (1, 1, 1),
        'gas_consumption': (1, 2, 1),
        'oil_consumption': (2, 1, 1)
    }

    models, scalers = train_models(df, fuel_columns, arima_orders, window_size=3, epochs=200)

    current_values = {
    'oil_consumption': oil,
    'coal_consumption': coal,
    'gas_consumption': gas
    }

    forecasts = forecast_from_input(current_values, years, models, scalers, window_size=3)

    # Print only hybrid forecast in plain text (can also use JSON)
    # for fuel, values in forecasts.items():
    #     print(f"{fuel}: " + ", ".join([f"{v:.2f}" for v in values]))
    order = ['oil_consumption', 'coal_consumption', 'gas_consumption']
    for fuel in order:
        values = forecasts[fuel]
        print(f"{fuel}: " + ", ".join([f"{v:.2f}" for v in values]))


if __name__ == "__main__":
    main()