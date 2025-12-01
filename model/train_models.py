import pandas as pd
import numpy as np
import os
import pickle
import matplotlib.pyplot as plt
import json 
from statsmodels.tsa.arima.model import ARIMA
from sklearn.preprocessing import MinMaxScaler
from sklearn.metrics import mean_squared_error, mean_absolute_error, r2_score
from tensorflow.keras.models import Sequential
from tensorflow.keras.layers import LSTM, Dense
# from sklearn.metrics import mean_absolute_error


def create_sequences(data, window):
    
    # Creates input-output sequences for LSTM training
    # Args:
    #     data: Time series data (scaled)
    #     window: Number of past time steps to use for prediction
    # Returns:
    #     X: Input sequences (shape: [samples, window])
    #     y: Output values (shape: [samples])
    
    X, y = [], []
    for j in range(window, len(data)):
        X.append(data[j - window:j])    # past window values
        y.append(data[j])               # next value to predict
    return np.array(X), np.array(y)

def train_save_models():
    #data loading and preparation
    df = pd.read_csv("C:\\xampp\\htdocs\\fyp-dev-3\\model\\MY_EnergyCons.csv")
    df['year'] = pd.to_datetime(df['year'], format='%Y')
    df.set_index('year', inplace=True)

    fuel_columns = ['coal_consumption', 'gas_consumption', 'oil_consumption']
    
    #arima orders of p,d,q - defined through empirical testing/experimentation
    arima_orders = {
        'coal_consumption': (1, 1, 1),
        'gas_consumption': (1, 2, 1),
        'oil_consumption': (2, 1, 1)
    }

    #lstm parameters
    window_size = 3 #no. of past years to consider for prediction
    epochs = 100    #training iterations

    #directory path
    models_dir = "C:\\xampp\\htdocs\\fyp-dev-3\\model\\saved_models"
    plot_dir = "C:\\xampp\\htdocs\\fyp-dev-3\\static\\plots"
    os.makedirs(models_dir, exist_ok=True)
    os.makedirs(plot_dir, exist_ok=True)

    #training and testing split
    train_size = int(len(df) * 0.8) #80% train, 20% test
    train_df = df.iloc[:train_size] #training data for earlier years
    test_df = df.iloc[train_size:]  #testing data for most recent years
    
    rmse_results = {} #store evaluation metrics

    #model training looping
    for col in fuel_columns:
        print(f"Training models for: {col}")
        train, test = train_df[col], test_df[col]

        # ARIMA MODEL
        # Train ARIMA
        arima_model = ARIMA(train, order=arima_orders[col]).fit()
        arima_pred = arima_model.forecast(steps=len(test))  #predict test period

        # Save ARIMA model
        with open(f"{models_dir}/{col}_arima.pkl", "wb") as f:
            pickle.dump(arima_model, f)

        # LSTM MODEL
        # LSTM Processing
        #scale entire series of train+test to [0 to 1]
        full_series = pd.concat([train, test])
        
        #scaling for LSTM - no need for ARIMA bcs it relies on differencing (d) to normalise
        scaler = MinMaxScaler()
        #MinMaxScaler() is used bcs LSTM is sensitive to big values, so scale to 0-1
        scaled = scaler.fit_transform(full_series.values.reshape(-1, 1))

        # Save scaler
        with open(f"{models_dir}/{col}_scaler.pkl", "wb") as f:
            pickle.dump(scaler, f)

        #create sequences for LSTM, use window_size = 3
        X, y = create_sequences(scaled, window_size)
        
        #Split sequences into train/test
        X_train = X[:len(train) - window_size]
        y_train = y[:len(train) - window_size]
        X_test = X[len(train) - window_size:]
        y_test = y[len(train) - window_size:]

        #Reshape for LSTM input: [samples, timesteps, features], LSTM expects 3D input
        X_train = X_train.reshape((X_train.shape[0], X_train.shape[1], 1))
        X_test = X_test.reshape((X_test.shape[0], X_test.shape[1], 1))

        # Build and train LSTM
        lstm_model = Sequential()
        lstm_model.add(LSTM(64, activation='relu', input_shape=(window_size, 1)))
        lstm_model.add(Dense(1)) #single output neuron
        lstm_model.compile(optimizer='adam', loss='mse')
        
        #train model
        lstm_model.fit(X_train, y_train, epochs=epochs, verbose=0)

        # Save LSTM model
        lstm_model.save(f"{models_dir}/{col}_lstm.h5")

        # PREDICTIONS AND EVALUATION
        # LSTM prediction and inverse transform, inverse to original scale 
        y_pred_lstm = lstm_model.predict(X_test, verbose=0)
        y_pred_lstm_inv = scaler.inverse_transform(y_pred_lstm)
        y_test_inv = scaler.inverse_transform(y_test)

        # Hybrid model - averaging
        hybrid_pred = (arima_pred.values + y_pred_lstm_inv.flatten()) / 2

        # Calculate RMSE
        arima_rmse = np.sqrt(mean_squared_error(test, arima_pred))
        lstm_rmse = np.sqrt(mean_squared_error(y_test_inv, y_pred_lstm_inv))
        hybrid_rmse = np.sqrt(mean_squared_error(test, hybrid_pred))

        # Calculate MAE
        arima_mae = mean_absolute_error(test, arima_pred)
        lstm_mae = mean_absolute_error(y_test_inv, y_pred_lstm_inv)
        hybrid_mae = mean_absolute_error(test, hybrid_pred)

        # Calculate r^2
        arima_r2 = r2_score(test, arima_pred)
        lstm_r2 = r2_score(y_test_inv, y_pred_lstm_inv)
        hybrid_r2 = r2_score(test, hybrid_pred)
        
        print(f"[INFO] {col} Metrics:")
        print(f"   ARIMA  - RMSE: {arima_rmse:.2f}, MAE: {arima_mae:.2f}, R2: {arima_r2:.2f}")
        print(f"   LSTM   - RMSE: {lstm_rmse:.2f}, MAE: {lstm_mae:.2f}, R2: {lstm_r2:.2f}")
        print(f"   Hybrid - RMSE: {hybrid_rmse:.2f}, MAE: {hybrid_mae:.2f}, R2: {hybrid_r2:.2f}")
        
        # Store metrics
        rmse_results[col] = {
            'ARIMA': {
                'RMSE': round(arima_rmse, 2),
                'MAE': round(arima_mae, 2),
                'R2': round(arima_r2, 2)
            },
            'LSTM': {
                'RMSE': round(lstm_rmse, 2),
                'MAE': round(lstm_mae, 2),
                'R2': round(lstm_r2, 2)
            },
            'Hybrid': {
                'RMSE': round(hybrid_rmse, 2),
                'MAE': round(hybrid_mae, 2),
                'R2': round(hybrid_r2, 2)
            }
        }
        
        # Plot predictions
        plt.figure(figsize=(10, 4))
        plt.plot(test.index, test.values, label='Actual', color='black')
        plt.plot(test.index, arima_pred, label='ARIMA', linestyle='--', color='red')
        plt.plot(test.index, y_pred_lstm_inv.flatten(), label='LSTM', linestyle=':', color='orange')
        plt.plot(test.index, hybrid_pred, label='Hybrid', color='green')
        plt.title(f'{col} - Model Comparison')
        plt.xlabel('Year')
        plt.ylabel('Energy Consumption')
        plt.legend()
        plt.grid(True)
        plt.tight_layout()
        plt.savefig(f"{plot_dir}/{col}_training_accuracy.png")
        plt.close()

    # After finishing the loop, save the RMSE dictionary to JSON
    rmse_json_path = os.path.join(models_dir, "rmse_results.json")
    with open(rmse_json_path, "w") as json_file:
        json.dump(rmse_results, json_file)
    
    print("All models trained and saved successfully.")

if __name__ == "__main__":
    train_save_models()