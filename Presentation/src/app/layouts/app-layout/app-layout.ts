
import { Component } from '@angular/core';
import { Router, RouterLink, RouterOutlet } from '@angular/router';
import { CommonModule } from '@angular/common';

import { MatDialog, MatDialogModule } from '@angular/material/dialog';
import { MatToolbarModule } from '@angular/material/toolbar';
import { MatSidenavModule } from '@angular/material/sidenav';
import { MatButtonModule } from '@angular/material/button';
import { MatIconModule } from '@angular/material/icon';
import { MatListModule } from '@angular/material/list';
import { MatMenuModule } from '@angular/material/menu';
import { MatDividerModule } from '@angular/material/divider';
import { MatTooltipModule } from '@angular/material/tooltip';

import { LoginForm } from '../../forms/login-form/login-form';
import { RegistroForm } from '../../forms/registro-form/registro-form';
import { AuthService } from '../../core/services/auth.service';

@Component({
    selector: 'app-layout',
    imports: [
        RouterLink,
        RouterOutlet,
        CommonModule,
        MatDialogModule,
        MatToolbarModule,
        MatSidenavModule,
        MatButtonModule,
        MatIconModule,
        MatListModule,
        MatMenuModule,
        MatDividerModule,
        MatTooltipModule
    ],
    templateUrl: './app-layout.html',
    styleUrl: './app-layout.css'
})
export class AppLayout {

    constructor(
        private dialog: MatDialog,
        public authService: AuthService,
        private router: Router
    ) { }

    get menuItems() {
        const usuario = this.authService.usuarioActual();

        // Invitado
        if (!usuario) {
            return [
                { label: 'Inicio', icon: 'home', route: '/app/home' }
            ];
        }

        // Administrador
        if (usuario.rol === 'administrador') {
            return [
                { label: 'Inicio', icon: 'home', route: '/app/home' },
                { label: 'Hospedajes', icon: 'hotel', route: '/app/hospedajes' },
                { label: 'Habitaciones', icon: 'bed', route: '/app/habitaciones' },
                { label: 'Tours', icon: 'map', route: '/app/tours' },
                { label: 'Salidas', icon: 'event', route: '/app/salidas' },
                { label: 'Reservas', icon: 'book_online', route: '/app/reservas' },
                { label: 'Usuarios', icon: 'manage_accounts', route: '/app/usuarios' },
                { label: 'Reportes', icon: 'bar_chart', route: '/app/reportes' }
            ];
        }

        // Cliente
        return [
            { label: 'Inicio', icon: 'home', route: '/app/home' },
            { label: 'Hospedajes', icon: 'hotel', route: '/app/hospedajes' },
            { label: 'Habitaciones', icon: 'bed', route: '/app/habitaciones' },
            { label: 'Tours', icon: 'map', route: '/app/tours' },
            { label: 'Reservas', icon: 'book_online', route: '/app/reservas' }
        ];
    }

    abrirLogin() {
        const dialogRef = this.dialog.open(LoginForm, {
            width: '440px',
            maxWidth: '95vw',
            autoFocus: false,
            disableClose: false
        });

        dialogRef.afterClosed().subscribe(datos => {
            if (!datos) return;

            this.authService.login(datos).subscribe({
                next: () => {
                    this.router.navigate(['/app/home']);
                },
                error: (error) => {
                    console.error('Error al iniciar sesión:', error);
                    console.error('Código HTTP:', error.status);
                    console.error('URL solicitada:', error.url);
                    console.error('Mensaje:', error.message);
                    console.error('Respuesta del servidor:', error.error);

                    const mensaje = error.error?.mensaje
                        || error.error?.error
                        || (error.status === 0
                            ? 'No se pudo conectar con el servidor.'
                            : 'No se pudo iniciar sesión. Verifica tus credenciales.');

                    alert(mensaje);
                }
            });
        });
    }

    abrirRegistro() {
        const dialogRef = this.dialog.open(RegistroForm, {
            width: '560px',
            maxWidth: '95vw',
            autoFocus: false,
            disableClose: false
        });

        dialogRef.afterClosed().subscribe(datos => {
            if (!datos) return;

            this.authService.register(datos).subscribe({
                next: (respuesta: any) => {
                    alert(respuesta.mensaje || 'Cuenta creada correctamente.');
                },
                error: (error) => {
                    console.error('Error al registrar usuario:', error);

                    const mensaje = error.error?.mensaje
                        || error.error?.error
                        || 'No se pudo crear la cuenta.';

                    alert(mensaje);
                }
            });
        });
    }

    cerrarSesion() {
        this.authService.logout();
        this.router.navigate(['/app/home']);
    }
}
