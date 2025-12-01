import pandas as pd
import numpy as np
from statsmodels.tsa.arima.model import ARIMA
from sklearn.preprocessing import MinMaxScaler
from tensorflow.keras.models import Sequential
from tensorflow.keras.layers import LSTM, Dense

def create_sequences(data, window):
    X, y = [], []
    for j in range(window, len(data)):
        X.append(data[j-window:j])
        y.append(data[j])
    return np.array(X), np.array(y)

def train_models(df, fuel_columns, arima_orders, window_size=3, epochs=200):
    models = {}
    scalers = {}
    for col in fuel_columns:
        series = df[col]

        # Train ARIMA model
        print(f"Training ARIMA model for {col}...")
        arima_model = ARIMA(series, order=arima_orders[col]).fit()

        # Scale data for LSTM
        scaler = MinMaxScaler()
        scaled = scaler.fit_transform(series.values.reshape(-1,1))

        # Prepare sequences for LSTM
        X, y = create_sequences(scaled, window_size)
        X = X.reshape((X.shape[0], X.shape[1], 1))

        # Build and train LSTM model
        print(f"Training LSTM model for {col}...")
        lstm_model = Sequential()
        lstm_model.add(LSTM(64, activation='relu', input_shape=(window_size,1)))
        lstm_model.add(Dense(1))
        lstm_model.compile(optimizer='adam', loss='mse')
        lstm_model.fit(X, y, epochs=epochs, verbose=0)

        models[col] = {'arima': arima_model, 'lstm': lstm_model}
        scalers[col] = scaler
    return models, scalers

def forecast_from_input(current_values, years, models, scalers, window_size=3):
    forecasts = {}
    for col, current_val in current_values.items():
        arima_model = models[col]['arima']
        lstm_model = models[col]['lstm']
        scaler = scalers[col]

        # ARIMA forecast
        arima_forecast = arima_model.forecast(steps=years)

        # Scale current value
        scaled_val = scaler.transform(np.array(current_val).reshape(-1,1)).flatten()[0]

        # Prepare initial LSTM input sequence (this one repeat current_val window_size times)
        lstm_input_seq = np.array([scaled_val]*window_size).reshape((1, window_size, 1))

        lstm_forecast_scaled = []
        for _ in range(years):
            pred_scaled = lstm_model.predict(lstm_input_seq, verbose=0)[0][0]
            lstm_forecast_scaled.append(pred_scaled)
            lstm_input_seq = np.append(lstm_input_seq[:,1:,:], [[[pred_scaled]]], axis=1)

        lstm_forecast = scaler.inverse_transform(np.array(lstm_forecast_scaled).reshape(-1,1)).flatten()

        # Hybrid forecast (average)
        hybrid_forecast = (arima_forecast.values + lstm_forecast) / 2

        forecasts[col] = {
            'arima': arima_forecast.values,
            'lstm': lstm_forecast,
            'hybrid': hybrid_forecast
        }
    return forecasts

def main():
    # Load data
    df = pd.read_csv("MY_EnergyCons.csv")
    df['year'] = pd.to_datetime(df['year'], format='%Y')
    df.set_index('year', inplace=True)

    fuel_columns = ['coal_consumption', 'gas_consumption', 'oil_consumption']

    arima_orders = {
        'coal_consumption': (1, 1, 1),
        'gas_consumption': (1, 2, 1),
        'oil_consumption': (2, 1, 1)
    }

    print("Training models. This may take a few minutes...")
    models, scalers = train_models(df, fuel_columns, arima_orders, window_size=3, epochs=200)

    # Prompt user for current values and years to forecast
    current_values = {}
    for fuel in fuel_columns:
        while True:
            try:
                val = float(input(f"Enter current {fuel} value: "))
                current_values[fuel] = val
                break
            except ValueError:
                print("Invalid input. Please enter a numeric value.")

    while True:
        try:
            years_to_forecast = int(input("Enter number of years to forecast (integer): "))
            if years_to_forecast <= 0:
                raise ValueError()
            break
        except ValueError:
            print("Invalid input. Please enter a positive integer.")

    print("\nForecasting...\n")
    forecasts = forecast_from_input(current_values, years_to_forecast, models, scalers, window_size=3)

    # Print the forecasts 
    for fuel, preds in forecasts.items():
        print(f"--- {fuel.upper()} ---")
        for i in range(years_to_forecast):
            print(f"Year {i+1}: ARIMA={preds['arima'][i]:.2f}, LSTM={preds['lstm'][i]:.2f}, Hybrid={preds['hybrid'][i]:.2f}")
        print()

if __name__ == "__main__":
    main()
