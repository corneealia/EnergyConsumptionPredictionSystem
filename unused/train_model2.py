import pandas as pd
import numpy as np
from statsmodels.tsa.arima.model import ARIMA
from sklearn.preprocessing import MinMaxScaler
from sklearn.metrics import mean_squared_error, mean_absolute_error, r2_score
from tensorflow.keras.models import Sequential
from tensorflow.keras.layers import LSTM, Dense

def create_sequences(data, window):
    X, y = [], []
    for j in range(window, len(data)):
        X.append(data[j - window:j])
        y.append(data[j])
    return np.array(X), np.array(y)

def train_save_models():
    df = pd.read_csv("C:\\xampp\\htdocs\\fyp-dev-3\\model\\MY_EnergyCons.csv")
    df['year'] = pd.to_datetime(df['year'], format='%Y')
    df.set_index('year', inplace=True)

    fuel_columns = ['coal_consumption', 'gas_consumption', 'oil_consumption']
    arima_orders = {
        'coal_consumption': (1, 1, 1),
        'gas_consumption': (1, 2, 1),
        'oil_consumption': (1, 2, 1)
    }

    window_size = 3
    epochs = 200

    train_size = int(len(df) * 0.8)
    train_df = df.iloc[:train_size]
    test_df = df.iloc[train_size:]

    print("\n=== Residual-Based Hybrid Model Evaluation ===\n")

    for col in fuel_columns:
        print(f"📌 Fuel Type: {col}")

        train, test = train_df[col], test_df[col]

        # ARIMA Model
        arima_model = ARIMA(train, order=arima_orders[col]).fit()
        arima_fitted = arima_model.fittedvalues
        arima_forecast = arima_model.forecast(steps=len(test))

        # Residuals from ARIMA
        residuals = train - arima_fitted
        scaler = MinMaxScaler()
        scaled_residuals = scaler.fit_transform(residuals.values.reshape(-1, 1))

        # Prepare sequences for LSTM
        X, y = create_sequences(scaled_residuals, window_size)
        X = X.reshape((X.shape[0], X.shape[1], 1))

        # LSTM Model on residuals
        lstm_model = Sequential()
        lstm_model.add(LSTM(64, activation='relu', input_shape=(window_size, 1)))
        lstm_model.add(Dense(1))
        lstm_model.compile(optimizer='adam', loss='mse')
        lstm_model.fit(X, y, epochs=epochs, verbose=0)

        # Predict residuals on full series
        full_series = pd.concat([train, test])
        arima_all = ARIMA(full_series, order=arima_orders[col]).fit()
        arima_pred_full = arima_all.fittedvalues
        residuals_full = full_series - arima_pred_full

        scaled_residuals_full = scaler.transform(residuals_full.values.reshape(-1, 1))
        X_all, _ = create_sequences(scaled_residuals_full, window_size)
        X_all = X_all.reshape((X_all.shape[0], X_all.shape[1], 1))

        lstm_pred_scaled = lstm_model.predict(X_all, verbose=0)
        lstm_pred_inv = scaler.inverse_transform(lstm_pred_scaled)

        # Extract only test predictions
        lstm_pred_test = lstm_pred_inv[-len(test):].flatten()

        # Hybrid = ARIMA forecast + LSTM residual prediction
        hybrid_pred = arima_forecast.values + lstm_pred_test

        # Metrics
        arima_rmse = np.sqrt(mean_squared_error(test, arima_forecast))
        hybrid_rmse = np.sqrt(mean_squared_error(test, hybrid_pred))

        arima_mae = mean_absolute_error(test, arima_forecast)
        hybrid_mae = mean_absolute_error(test, hybrid_pred)

        arima_r2 = r2_score(test, arima_forecast)
        hybrid_r2 = r2_score(test, hybrid_pred)

        # Print metrics
        print(f"[ARIMA]   RMSE: {arima_rmse:.2f}, MAE: {arima_mae:.2f}, R²: {arima_r2:.2f}")
        print(f"[Hybrid]  RMSE: {hybrid_rmse:.2f}, MAE: {hybrid_mae:.2f}, R²: {hybrid_r2:.2f}")
        print("--------------------------------------------------")

if __name__ == "__main__":
    train_save_models()
