# Data

| File | In git | What it is |
|---|---|---|
| `gate_test.csv` | yes | 7,500 flows (1,500 per class: DoS, MITM ARP Spoofing, Mirai, Normal, Scan) drawn only from the 20% test split (`random_state=42`). Used by the CI quality gate. Made by `backend/make_gate_data.py`. |
| `sample_inputs.csv` | yes | One test-split row with the 15 model features, used as an example input. |
| `processed.csv` | no (git-ignored, too large) | The preprocessed IoTID20 table used for training (`backend/train_bundle.py`) and for building the gate set. |

## Source dataset

IoTID20 (IoT Network Intrusion Dataset): Kang, H.; Ahn, D.H.; Lee, G.M.; Yoo, J.D.; Park, K.H.; Kim, H.K. IEEE DataPort, 2019.
DOI: https://doi.org/10.21227/q70p-q449 (file `IoT_Network_Intrusion_Dataset.csv`, free account required).

## Rebuilding the data locally

1. Download `IoT_Network_Intrusion_Dataset.csv` from the DOI above.
2. Preprocess it into `data/processed.csv` (target column `Cat`; the 15 features listed in `backend/train_bundle.py`).
3. `python backend/train_bundle.py` (trains and saves `backend/models/model_bundle.joblib`).
4. `python backend/make_gate_data.py` (rebuilds `data/gate_test.csv`).
5. `python backend/quality_gate.py 0.60` (expect `QUALITY GATE: PASSED`, exit code 0).

The full dataset is not committed because of its size and because it is published under its own terms on IEEE DataPort. Everything CI needs (the trained model and the gate set) is in the repository.
