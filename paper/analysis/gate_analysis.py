"""Recompute the gate-set numbers in paper v2 (Tables 5, 6 and A2, and the shared-vector analysis).

Usage (repository root):
    python paper/analysis/gate_analysis.py                      # released model, E14
    git show c96985c:backend/models/model_bundle.joblib > e13.joblib
    python paper/analysis/gate_analysis.py e13.joblib           # unweighted model, E13
"""
import sys
from math import sqrt
from pathlib import Path

import joblib
import numpy as np
import pandas as pd
from sklearn.inspection import permutation_importance
from sklearn.metrics import (accuracy_score, classification_report, confusion_matrix,
                             roc_auc_score)

ROOT = Path(__file__).resolve().parents[2]
MITM, SCAN = "MITM ARP Spoofing", "Scan"

path = sys.argv[1] if len(sys.argv) > 1 else ROOT / "backend/models/model_bundle.joblib"
bundle = joblib.load(path)
model, features = bundle["pipeline"], bundle["features"]
data = pd.read_csv(ROOT / "data/gate_test.csv")
X, y = data[features], data["Cat"]
classes = list(model.classes_)
pred = pd.Series(model.predict(X), index=data.index)

print("Boosting iterations after early stopping:", model[-1].n_iter_)
print(f"Accuracy {accuracy_score(y, pred):.4f}   AUC (one-vs-rest, macro) "
      f"{roc_auc_score(y, model.predict_proba(X), multi_class='ovr', average='macro'):.4f}")
print(classification_report(y, pred, digits=4))
print(pd.DataFrame(confusion_matrix(y, pred, labels=classes), classes, classes).to_string())

print("\nRecall with 95% Wilson interval")
z = 1.96
for c in classes:
    n, r = (y == c).sum(), (pred[y == c] == c).mean()
    mid = (r + z * z / (2 * n)) / (1 + z * z / n)
    half = z * sqrt(r * (1 - r) / n + z * z / (4 * n * n)) / (1 + z * z / n)
    print(f"  {c:20s} {r:.4f}  [{mid - half:.4f}, {mid + half:.4f}]")

print("\nFeature vectors shared between classes")
groups = data.groupby(features)["Cat"]
shared = groups.transform("nunique") > 1
twin = groups.transform(lambda s: {MITM, SCAN} <= set(s)).astype(bool)
missed = (y == MITM) & (pred == SCAN)
best = (groups.transform(lambda s: s.value_counts().idxmax()) == y).mean()
print("  unique vectors:", len(data.drop_duplicates(features)), "of", len(data))
print("  flows sharing a vector with another class:", shared.sum())
print("  MITM flows with an identical Scan flow:", ((y == MITM) & twin).sum())
print(f"  MITM predicted as Scan: {missed.sum()}, of which with an identical Scan flow: {(missed & twin).sum()}")
print(f"  highest accuracy any classifier can reach on this set: {best:.4f}")

print("\nPermutation importance (loss of balanced accuracy, points)")
imp = permutation_importance(model, X, y, scoring="balanced_accuracy", n_repeats=10,
                             random_state=42, n_jobs=-1)
for rank, i in enumerate(np.argsort(-imp.importances_mean), 1):
    print(f"  {rank:2d} {features[i]:20s} {imp.importances_mean[i] * 100:6.2f}  sd {imp.importances_std[i] * 100:.2f}")
