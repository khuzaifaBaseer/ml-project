import { Component, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { FEATURES } from './feature-schema';
import { PredictionService, PredictionResponse } from './prediction.service';

@Component({
  selector: 'app-root',
  standalone: true,
  imports: [CommonModule, FormsModule],
  templateUrl: './app.html',
  styleUrl: './app.css',
})
export class App {
  readonly fields = FEATURES;
  // Only the GitHub Pages copy is static (no API behind it). Localhost, Docker
  // Compose and the AWS EC2 public IP/DNS all have nginx forwarding /api/.
  readonly deployedStatic = window.location.hostname.endsWith('github.io');

  values: Record<string, string | number | null> = {};
  loading = signal(false);
  error = signal('');
  result = signal<PredictionResponse | null>(null);

  private api = inject(PredictionService);

  constructor() {
    for (const field of this.fields) this.values[field.name] = null;
  }

  submit() {
    this.error.set('');
    this.result.set(null);

    if (this.deployedStatic) {
      this.error.set('Static GitHub Pages demo: run the Docker Compose stack (locally or on AWS EC2) for predictions.');
      return;
    }

    const payload: Record<string, string | number> = {};
    for (const field of this.fields) {
      const value = this.values[field.name];
      if (value === null || value === '') {
        this.error.set(`Enter a value for ${field.label}`);
        return;
      }
      if (field.kind === 'number') {
        const numeric = Number(value);
        if (!Number.isFinite(numeric)) {
          this.error.set(`Invalid number for ${field.label}`);
          return;
        }
        if ((field.min !== undefined && numeric < field.min) ||
            (field.max !== undefined && numeric > field.max)) {
          this.error.set(`Out-of-range value for ${field.label}`);
          return;
        }
        payload[field.name] = numeric;
      } else {
        payload[field.name] = String(value);
      }
    }

    this.loading.set(true);
    this.api.predict(payload).subscribe({
      next: res => { this.result.set(res); this.loading.set(false); },
      error: err => {
        this.error.set(`API error ${err.status || ''}: ` +
          (err.error?.error || err.message || 'Check Flask terminal'));
        this.loading.set(false);
      },
    });
  }

  probabilityRows(res: PredictionResponse) {
    return (res.probabilities ?? []).map((p, i) => ({
      label: res.classes?.[i] ?? `Class ${i}`,
      percent: (p * 100).toFixed(2),
    }));
  }
}