import pandas as pd
import numpy as np
import matplotlib.pyplot as plt
from statsmodels.tsa.arima.model import ARIMA
from statsmodels.graphics.tsaplots import plot_acf, plot_pacf
from sklearn.preprocessing import MinMaxScaler
from sklearn.metrics import mean_squared_error
from sklearn.metrics import mean_absolute_error, r2_score
from tensorflow.keras.models import Sequential
from tensorflow.keras.layers import LSTM, Dense

# Load and preprocess data
df = pd.read_csv("MY_EnergyCons.csv")
df['year'] = pd.to_datetime(df['year'], format='%Y')
df.set_index('year', inplace=True)

# Columns to forecast
fuel_columns = ['coal_consumption', 'gas_consumption', 'oil_consumption']

# Split data
train_size = int(len(df) * 0.8)
train_df = df.iloc[:train_size]
test_df = df.iloc[train_size:]

# Manual ARIMA orders 
arima_orders = {
    'coal_consumption': (1, 1, 1),
    'gas_consumption': (1, 1, 1),
    'oil_consumption': (1, 1, 1)
}

# Function to plot ACF and PACF
def plot_acf_pacf(series, lags=20, title=''):
    fig, axes = plt.subplots(1, 2, figsize=(15,4))
    plot_acf(series, lags=lags, ax=axes[0])
    plot_pacf(series, lags=lags, ax=axes[1])
    axes[0].set_title(f'ACF - {title}')
    axes[1].set_title(f'PACF - {title}')
    plt.show()

# Plot ACF/PACF for each fuel to help for ARIMA parameter selection
for col in fuel_columns:
    print(f"Plotting ACF and PACF for {col}")
    plot_acf_pacf(train_df[col], title=col)

# Results
rmse_summary = {}

# Plotting
fig, axs = plt.subplots(len(fuel_columns), 3, figsize=(18, 12))
fig.subplots_adjust(hspace=0.5)

# Hybrid model loop
for i, col in enumerate(fuel_columns):
    print(f"\n=== {col.upper()} ===")
    train, test = train_df[col], test_df[col]

    # --- ARIMA ---
    order = arima_orders[col]
    arima_model = ARIMA(train, order=order).fit()
    arima_pred = arima_model.forecast(steps=len(test))
    rmse_arima = np.sqrt(mean_squared_error(test, arima_pred))
    mae_arima = mean_absolute_error(test, arima_pred)
    r2_arima = r2_score(test, arima_pred)
    rmse_summary[f'{col}_arima'] = {'RMSE': rmse_arima, 'MAE': mae_arima, 'R2': r2_arima}


    axs[i, 0].plot(train.index, train, label='Train')
    axs[i, 0].plot(test.index, test, label='Test')
    axs[i, 0].plot(test.index, arima_pred, label='ARIMA', color='red')
    axs[i, 0].set_title(f'{col} - ARIMA (order={order}) RMSE: {rmse_arima:.2f}')
    axs[i, 0].legend()
    axs[i, 0].grid(True)

    # --- LSTM ---
    series = pd.concat([train, test])
    scaler = MinMaxScaler()
    scaled = scaler.fit_transform(series.values.reshape(-1, 1))

    def create_sequences(data, window):
        X, y = [], []
        for j in range(window, len(data)):
            X.append(data[j-window:j])
            y.append(data[j])
        return np.array(X), np.array(y)

    window_size = 3
    X, y = create_sequences(scaled, window_size)

    X_train = X[:len(train)-window_size]
    y_train = y[:len(train)-window_size]
    X_test = X[len(train)-window_size:]
    y_test = y[len(train)-window_size:]

    X_train = X_train.reshape((X_train.shape[0], X_train.shape[1], 1))
    X_test = X_test.reshape((X_test.shape[0], X_test.shape[1], 1))

    lstm_model = Sequential()
    lstm_model.add(LSTM(64, activation='relu', input_shape=(window_size, 1)))
    lstm_model.add(Dense(1))
    lstm_model.compile(optimizer='adam', loss='mse')
    lstm_model.fit(X_train, y_train, epochs=200, verbose=0)

    y_pred_lstm = lstm_model.predict(X_test)
    y_pred_lstm_inv = scaler.inverse_transform(y_pred_lstm)
    y_test_inv = scaler.inverse_transform(y_test)

    rmse_lstm = np.sqrt(mean_squared_error(y_test_inv, y_pred_lstm_inv))
    mae_lstm = mean_absolute_error(y_test_inv, y_pred_lstm_inv)
    r2_lstm = r2_score(y_test_inv, y_pred_lstm_inv)
    rmse_summary[f'{col}_lstm'] = {'RMSE': rmse_lstm, 'MAE': mae_lstm, 'R2': r2_lstm}


    axs[i, 1].plot(test.index, y_test_inv, label='Actual')
    axs[i, 1].plot(test.index, y_pred_lstm_inv, label='LSTM', color='orange')
    axs[i, 1].set_title(f'{col} - LSTM RMSE: {rmse_lstm:.2f}')
    axs[i, 1].legend()
    axs[i, 1].grid(True)

    # --- Hybrid (Average) ---
    hybrid_pred = (arima_pred.values + y_pred_lstm_inv.flatten()) / 2
    rmse_hybrid = np.sqrt(mean_squared_error(test, hybrid_pred))
    mae_hybrid = mean_absolute_error(test, hybrid_pred)
    r2_hybrid = r2_score(test, hybrid_pred)
    rmse_summary[f'{col}_hybrid'] = {'RMSE': rmse_hybrid, 'MAE': mae_hybrid, 'R2': r2_hybrid}


    axs[i, 2].plot(test.index, test, label='Actual')
    axs[i, 2].plot(test.index, hybrid_pred, label='Hybrid', color='green')
    axs[i, 2].set_title(f'{col} - Hybrid RMSE: {rmse_hybrid:.2f}')
    axs[i, 2].legend()
    axs[i, 2].grid(True)

plt.tight_layout()
plt.show()

# Print RMSEs
print("\n=== RMSE SUMMARY ===")
for key, metrics in rmse_summary.items():
    print(f"{key.upper()}: RMSE={metrics['RMSE']:.2f}, MAE={metrics['MAE']:.2f}, R²={metrics['R2']:.2f}")


# === RMSE SUMMARY ===
# current parameter pdq = 111,121,211, epochs 200 for lstm

# coal_consumption_arima: 21.08
# coal_consumption_lstm: 23.21
# coal_consumption_hybrid: 21.75

# gas_consumption_arima: 27.04
# gas_consumption_lstm: 23.30
# gas_consumption_hybrid: 23.37

# oil_consumption_arima: 34.42
# oil_consumption_lstm: 32.82
# oil_consumption_hybrid: 32.62

