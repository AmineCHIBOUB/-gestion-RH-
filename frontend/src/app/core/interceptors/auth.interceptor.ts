import { HttpInterceptorFn, HttpErrorResponse } from '@angular/common/http';
import { inject } from '@angular/core';
import { Router } from '@angular/router';
import { AuthService } from '../services/auth.service';
import { catchError, throwError } from 'rxjs';

export const authInterceptor: HttpInterceptorFn = (req, next) => {
  const authService = inject(AuthService);
  const router = inject(Router);
  const token = authService.getToken();
  
  let authReq = req;
  if (token) {
    // Pas de Content-Type forcé : Angular le choisit, et l'envoi de fichiers en dépend
    authReq = req.clone({
      setHeaders: { Authorization: `Bearer ${token}`, Accept: 'application/json' }
    });
  }

  return next(authReq).pipe(
    catchError((error: HttpErrorResponse) => {
      console.error('Auth Interceptor Error:', {
        status: error.status,
        message: error.message,
        url: req.url
      });
      
      if (error.status === 401) {
        authService.clearSession();
        router.navigate(['/login']);
      }
      return throwError(() => error);
    })
  );
};
