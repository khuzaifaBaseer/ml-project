import { TestBed } from '@angular/core/testing';
import { provideHttpClient } from '@angular/common/http';
import { App } from './app';

describe('App', () => {
  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [App],
      providers: [provideHttpClient()],
    }).compileComponents();
  });

  it('should create the app', () => {
    const fixture = TestBed.createComponent(App);
    expect(fixture.componentInstance).toBeTruthy();
  });

  it('should render title', async () => {
    const fixture = TestBed.createComponent(App);
    await fixture.whenStable();
    const compiled = fixture.nativeElement as HTMLElement;
    expect(compiled.querySelector('h1')?.textContent).toContain('IoT Intrusion Detection Dashboard');
  });

  it('should render one input per model feature', async () => {
    const fixture = TestBed.createComponent(App);
    await fixture.whenStable();
    const inputs = (fixture.nativeElement as HTMLElement).querySelectorAll('form input');
    expect(inputs.length).toBe(fixture.componentInstance.fields.length);
  });

  it('should allow predictions outside GitHub Pages (e.g. on EC2)', () => {
    const fixture = TestBed.createComponent(App);
    expect(fixture.componentInstance.deployedStatic).toBe(false);
  });
});
