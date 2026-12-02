import { Routes } from '@angular/router';
import { AppLayout } from './layouts/app-layout/app-layout';
import { Bienvenida } from './pages/bienvenida/bienvenida';
import { Hospedajes } from './pages/hospedajes/hospedajes';
import { Habitaciones } from './pages/habitaciones/habitaciones';
import { Tours } from './pages/tours/tours';
import { Salidas } from './pages/salidas/salidas';
import { Reservas } from './pages/reservas/reservas';
import { Usuarios } from './pages/usuarios/usuarios';
import { Home } from './pages/home/home';
import { authGuard } from './core/guards/auth.guard';
import { roleGuard } from './core/guards/role.guard';
import { Reportes } from './pages/reportes/reportes';

export const routes: Routes = [

    {
        path: '',
        component: Bienvenida,
        pathMatch: 'full'
    },

    {
        path: 'app',
        component: AppLayout,

        children: [

            {
                path: '',
                redirectTo: 'home',
                pathMatch: 'full'
            },

            {
                path: 'home',
                component: Home
            },

            {
                path: 'hospedajes',
                component: Hospedajes,
                canActivate: [authGuard]
            },

            {
                path: 'habitaciones',
                component: Habitaciones,
                canActivate: [authGuard]
            },

            {
                path: 'tours',
                component: Tours,
                canActivate: [authGuard]
            },

            {
                path: 'reservas',
                component: Reservas,
                canActivate: [authGuard]
            },

            {
                path: 'salidas',
                component: Salidas,
                canActivate: [authGuard, roleGuard],
                data: {
                    roles: ['administrador']
                }
            },

            {
                path: 'usuarios',
                component: Usuarios,
                canActivate: [authGuard, roleGuard],
                data: {
                    roles: ['administrador']
                }
            },
            {
                path: 'reportes',
                component: Reportes,
                canActivate: [authGuard, roleGuard],
                data: {
                    roles: ['administrador']
                }
            }

        ]
    },

    {
        path: '**',
        redirectTo: ''
    }

];
