def predict(oil, coal, gas):
    """
    Predict energy consumption using a simulated hybrid model.

    In a real implementation, you would load trained ARIMA + LSTM models.
    """

    # Simulated ARIMA predictions
    arima_oil = oil * 1.03
    arima_coal = coal * 0.98
    arima_gas = gas * 1.01

    # Simulated LSTM residual predictions
    lstm_residual_oil = oil * 0.02
    lstm_residual_coal = coal * -0.01
    lstm_residual_gas = gas * 0.015

    # Combine for hybrid prediction
    hybrid_oil = arima_oil + lstm_residual_oil
    hybrid_coal = arima_coal + lstm_residual_coal
    hybrid_gas = arima_gas + lstm_residual_gas

    hybrid_avg = round((hybrid_oil + hybrid_coal + hybrid_gas) / 3, 2)

    return {
        "ARIMA": round((arima_oil + arima_coal + arima_gas) / 3, 2),
        "LSTM": round((lstm_residual_oil + lstm_residual_coal + lstm_residual_gas) / 3, 2),
        "Hybrid": hybrid_avg
    }
