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

    print("\n=== Averaging-Based Hybrid Model Evaluation ===\n")

    for col in fuel_columns:
        print(f"📌 Fuel Type: {col}")
        train, test = train_df[col], test_df[col]

        # ARIMA Model
        arima_model = ARIMA(train, order=arima_orders[col]).fit()
        arima_forecast = arima_model.forecast(steps=len(test))

        # LSTM on full original series
        full_series = pd.concat([train, test])
        scaler = MinMaxScaler()
        scaled = scaler.fit_transform(full_series.values.reshape(-1, 1))

        X, y = create_sequences(scaled, window_size)
        X_train = X[:len(train) - window_size]
        y_train = y[:len(train) - window_size]
        X_test = X[len(train) - window_size:]
        y_test = y[len(train) - window_size:]

        X_train = X_train.reshape((X_train.shape[0], X_train.shape[1], 1))
        X_test = X_test.reshape((X_test.shape[0], X_test.shape[1], 1))

        # LSTM Model
        lstm_model = Sequential()
        lstm_model.add(LSTM(64, activation='relu', input_shape=(window_size, 1)))
        lstm_model.add(Dense(1))
        lstm_model.compile(optimizer='adam', loss='mse')
        lstm_model.fit(X_train, y_train, epochs=epochs, verbose=0)

        # LSTM Prediction
        y_pred_lstm = lstm_model.predict(X_test, verbose=0)
        y_pred_lstm_inv = scaler.inverse_transform(y_pred_lstm)
        y_test_inv = scaler.inverse_transform(y_test)

        # Averaging-based hybrid
        hybrid_pred = (arima_forecast.values + y_pred_lstm_inv.flatten()) / 2

        # Metrics
        arima_rmse = np.sqrt(mean_squared_error(test, arima_forecast))
        lstm_rmse = np.sqrt(mean_squared_error(y_test_inv, y_pred_lstm_inv))
        hybrid_rmse = np.sqrt(mean_squared_error(test, hybrid_pred))

        arima_mae = mean_absolute_error(test, arima_forecast)
        lstm_mae = mean_absolute_error(y_test_inv, y_pred_lstm_inv)
        hybrid_mae = mean_absolute_error(test, hybrid_pred)

        arima_r2 = r2_score(test, arima_forecast)
        lstm_r2 = r2_score(y_test_inv, y_pred_lstm_inv)
        hybrid_r2 = r2_score(test, hybrid_pred)

        # Print metrics
        print(f"[ARIMA]   RMSE: {arima_rmse:.2f}, MAE: {arima_mae:.2f}, R²: {arima_r2:.2f}")
        print(f"[LSTM]    RMSE: {lstm_rmse:.2f}, MAE: {lstm_mae:.2f}, R²: {lstm_r2:.2f}")
        print(f"[Hybrid]  RMSE: {hybrid_rmse:.2f}, MAE: {hybrid_mae:.2f}, R²: {hybrid_r2:.2f}")
        print("--------------------------------------------------")

if __name__ == "__main__":
    train_save_models()
