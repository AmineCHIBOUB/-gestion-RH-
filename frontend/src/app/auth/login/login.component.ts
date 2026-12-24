import { Component, OnInit } from '@angular/core';
import { FormBuilder, FormGroup, Validators, ReactiveFormsModule } from '@angular/forms';
import { Router } from '@angular/router';
import { CommonModule } from '@angular/common';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { MatButtonModule } from '@angular/material/button';
import { MatIconModule } from '@angular/material/icon';
import { MosaiqueComponent } from '../../shared/mosaique/mosaique.component';
import { FriseMoisComponent } from '../../shared/frise-mois/frise-mois.component';
import { HttpClient } from '@angular/common/http';
import { environment } from '../../../environments/environment';
import { AuthService, AuthResponse } from '../../core/services/auth.service';

@Component({
  selector: 'app-login',
  standalone: true,
  imports: [
    CommonModule,
    ReactiveFormsModule,
    FriseMoisComponent,
    MosaiqueComponent,
    MatFormFieldModule,
    MatInputModule,
    MatButtonModule,
    MatIconModule
  ],
  templateUrl: './login.component.html',
  styleUrls: ['./login.component.css']
})
export class LoginComponent implements OnInit {
  loginForm!: FormGroup;
  isLoading = false;
  hidePassword = true;
  erreur = '';
  demo: { mot_de_passe: string | null; comptes: { role: string; email: string }[] } = { mot_de_passe: null, comptes: [] };

  constructor(
    private fb: FormBuilder,
    private authService: AuthService,
    private router: Router,
    private http: HttpClient
  ) {}

  ngOnInit(): void {
    // Vide hors démonstration publique : la page reste celle d'une vraie connexion
    this.http.get<typeof this.demo>(`${environment.apiUrl}/demo`).subscribe({ next: demo => this.demo = demo, error: () => {} });
    this.loginForm = this.fb.group({
      email: ['', [Validators.required, Validators.email]],
      password: ['', [Validators.required, Validators.minLength(6)]]
    });
  }

  essayer(email: string): void {
    this.loginForm.setValue({ email, password: this.demo.mot_de_passe });
    this.onSubmit();
  }

  onSubmit(): void {
    if (this.loginForm.invalid) {
      this.loginForm.markAllAsTouched();
      return;
    }

    this.isLoading = true;
    this.erreur = '';
    const { email, password } = this.loginForm.value;

    this.authService.login(email, password).subscribe({
      next: (response: AuthResponse) => {
        this.isLoading = false;
        this.router.navigateByUrl(response.redirect_path);
      },
      error: (error: any) => {
        this.isLoading = false;
        this.erreur = error.status === 0
          ? 'Le serveur ne répond pas. Vérifiez votre connexion, puis réessayez.'
          : error.status === 429
            ? 'Trop d’essais. Réessayez dans une minute.'
            : error.error?.message || 'La connexion a échoué. Réessayez.';
      }
    });
  }

  getEmailErrorMessage(): string {
    const emailControl = this.loginForm.get('email');
    if (emailControl?.hasError('required')) {
      return 'Saisissez votre adresse e-mail';
    }
    if (emailControl?.hasError('email')) {
      return 'Cette adresse e-mail est incomplète';
    }
    return '';
  }

  getPasswordErrorMessage(): string {
    const passwordControl = this.loginForm.get('password');
    if (passwordControl?.hasError('required')) {
      return 'Saisissez votre mot de passe';
    }
    if (passwordControl?.hasError('minlength')) {
      return 'Le mot de passe doit contenir au moins 6 caractères';
    }
    return '';
  }
}
