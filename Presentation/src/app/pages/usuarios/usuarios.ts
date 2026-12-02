import { Component, OnInit, inject, ChangeDetectorRef } from '@angular/core';
import { CommonModule, DatePipe } from '@angular/common';
import { MatDialog, MatDialogModule } from '@angular/material/dialog';
import { UsuariosService } from '../../core/services/usuarios.service';
import { UsuariosForm } from '../../forms/usuarios-form/usuarios-form';

@Component({
    selector: 'app-usuarios',
    imports: [
        CommonModule,
        DatePipe,
        MatDialogModule
    ],
    templateUrl: './usuarios.html',
    styleUrl: './usuarios.css'
})
export class Usuarios implements OnInit {

    private readonly dialog = inject(MatDialog);
    private readonly cdr = inject(ChangeDetectorRef);

    constructor(private usuariosService: UsuariosService) { }

    usuarios: any[] = [];
    usuariosOriginales: any[] = [];

    paginaActual = 0;
    limite = 10;

    filtroRol = 'todos';
    textoBusqueda = '';

    totalUsuarios = 0;
    usuariosActivos = 0;
    totalClientes = 0;
    totalAdministradores = 0;
    totalFiltrados = 0;

    ngOnInit(): void {
        this.cargarUsuarios();
    }

    cargarUsuarios(): void {
        this.usuariosService.obtenerUsuarios(0, 100).subscribe({
            next: (respuesta) => {
                this.usuariosOriginales = respuesta.data ?? [];
                this.actualizarResumen();
                this.paginaActual = 0;
                this.aplicarFiltros();

                this.cdr.markForCheck();
            },
            error: (error) => {
                console.error('Error al cargar usuarios:', error);

                alert(
                    error.error?.error ??
                    'No se pudieron cargar los usuarios.'
                );

                this.cdr.markForCheck();
            }
        });
    }

    get totalPaginas(): number {
        return Math.max(
            1,
            Math.ceil(this.totalFiltrados / this.limite)
        );
    }

    obtenerIniciales(usuario: any): string {
        const nombre = usuario.nombre?.trim()?.charAt(0) ?? '';
        const apellido = usuario.apellidos?.trim()?.charAt(0) ?? '';

        return (nombre + apellido).toUpperCase();
    }

    cambiarPagina(direccion: number): void {
        const nuevaPagina = this.paginaActual + direccion;

        if (nuevaPagina < 0 || nuevaPagina >= this.totalPaginas) {
            return;
        }

        this.paginaActual = nuevaPagina;
        this.aplicarFiltros();
    }

    actualizarResumen(): void {
        this.totalUsuarios = this.usuariosOriginales.length;

        this.usuariosActivos = this.usuariosOriginales.filter(
            usuario => usuario.estado?.toLowerCase() === 'activo'
        ).length;

        this.totalClientes = this.usuariosOriginales.filter(
            usuario => usuario.rol === 'cliente'
        ).length;

        this.totalAdministradores = this.usuariosOriginales.filter(
            usuario => usuario.rol === 'administrador'
        ).length;
    }

    filtrar(event: Event): void {
        this.textoBusqueda = (
            event.target as HTMLInputElement
        ).value.trim().toLowerCase();

        this.paginaActual = 0;
        this.aplicarFiltros();
    }

    filtrarRol(rol: string): void {
        this.filtroRol = rol;
        this.paginaActual = 0;
        this.aplicarFiltros();
    }

    aplicarFiltros(): void {
        let resultado = [...this.usuariosOriginales];

        if (this.filtroRol !== 'todos') {
            resultado = resultado.filter(
                usuario => usuario.rol === this.filtroRol
            );
        }

        if (this.textoBusqueda) {
            resultado = resultado.filter(usuario => {
                const nombreCompleto =
                    `${usuario.nombre ?? ''} ${usuario.apellidos ?? ''}`
                        .toLowerCase();

                return nombreCompleto.includes(this.textoBusqueda) ||
                    usuario.correo?.toLowerCase().includes(this.textoBusqueda) ||
                    usuario.telefono?.toLowerCase().includes(this.textoBusqueda);
            });
        }

        this.totalFiltrados = resultado.length;
        const inicio = this.paginaActual * this.limite;
        this.usuarios = resultado.slice(
            inicio,
            inicio + this.limite
        );
    }

    nuevoUsuario(): void {
        const dialogRef = this.dialog.open(UsuariosForm, {
            width: '650px',
            maxWidth: '95vw',
            maxHeight: '90vh',
            data: {}
        });

        dialogRef.afterClosed().subscribe(resultado => {
            if (!resultado) return;

            this.usuariosService.crearUsuario(resultado).subscribe({
                next: () => {
                    this.cargarUsuarios();
                    alert('Usuario registrado correctamente.');
                },
                error: (error) => {
                    console.error('Error al registrar usuario:', error);

                    alert(
                        error.error?.error ??
                        'No se pudo registrar el usuario.'
                    );
                }
            });
        });
    }

    editarUsuario(usuario: any): void {
        const dialogRef = this.dialog.open(UsuariosForm, {
            width: '650px',
            maxWidth: '95vw',
            maxHeight: '90vh',
            data: {
                data: { ...usuario }
            }
        });

        dialogRef.afterClosed().subscribe(resultado => {
            if (!resultado) return;

            this.usuariosService.actualizarUsuario(
                usuario.id_usuario,
                resultado
            ).subscribe({
                next: () => {
                    this.cargarUsuarios();
                    alert('Usuario actualizado correctamente.');
                },
                error: (error) => {
                    console.error('Error al actualizar usuario:', error);

                    alert(
                        error.error?.error ??
                        'No se pudo actualizar el usuario.'
                    );
                }
            });
        });
    }

    cambiarEstado(usuario: any): void {
        const nuevoEstado =
            usuario.estado?.toLowerCase() === 'activo'
                ? 'inactivo'
                : 'activo';

        const confirmar = confirm(
            `¿Deseas ${nuevoEstado === 'activo' ? 'activar' : 'desactivar'} la cuenta de ${usuario.nombre}?`
        );

        if (!confirmar) return;

        this.usuariosService.actualizarUsuario(
            usuario.id_usuario,
            { estado: nuevoEstado }
        ).subscribe({
            next: () => {
                this.cargarUsuarios();
                alert(
                    `Usuario ${nuevoEstado === 'activo' ? 'activado' : 'desactivado'} correctamente.`
                );
            },
            error: (error) => {
                console.error('Error al cambiar estado:', error);

                alert(
                    error.error?.error ??
                    'No se pudo cambiar el estado del usuario.'
                );
            }
        });
    }
}
