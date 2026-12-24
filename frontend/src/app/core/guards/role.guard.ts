import { inject } from '@angular/core';
import { ActivatedRouteSnapshot, CanActivateFn, Router } from '@angular/router';
import { map, take } from 'rxjs/operators';
import { AuthService } from '../services/auth.service';

/** Confort d'affichage : c'est l'API qui protège réellement les données. */
export const RoleGuard: CanActivateFn = (route: ActivatedRouteSnapshot) => {
  const router = inject(Router);
  const roles = route.data['roles'] as string[];

  return inject(AuthService).user$.pipe(
    take(1),
    map(user => !user ? router.parseUrl('/login') : roles.includes(user.role) || router.parseUrl(`/${user.role}`))
  );
};
