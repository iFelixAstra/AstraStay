
import { Component, OnInit, ChangeDetectorRef, inject } from '@angular/core';
import { CurrencyPipe } from '@angular/common';
import { MatDialog, MatDialogModule } from '@angular/material/dialog';

import {
    HabitacionesService,
    FiltrosHabitacion
} from '../../core/services/habitaciones.service';

import { HospedajesService } from '../../core/services/hospedajes.service';
import { AuthService } from '../../core/services/auth.service';
import { HabitacionesForm } from '../../forms/habitaciones-form/habitaciones-form';

@Component({
    selector: 'app-habitaciones',
    imports: [CurrencyPipe, MatDialogModule],
    templateUrl: './habitaciones.html',
    styleUrl: './habitaciones.css'
})
export class Habitaciones implements OnInit {

    private readonly dialog = inject(MatDialog);
    private readonly cdr = inject(ChangeDetectorRef);

    constructor(
        private habitacionesService: HabitacionesService,
        private hospedajesService: HospedajesService,
        public authService: AuthService
    ) {}

    habitaciones: any[] = [];
    hospedajes: any[] = [];

    paginaActual = 0;
    limite = 10;
    totalHabitaciones = 0;
    cargando = false;

    filtros: FiltrosHabitacion = {
        numero: '',
        tipo: '',
        id_hospedaje: '',
        estado: ''
    };

    get esAdministrador(): boolean {
        return this.authService.usuarioActual()?.rol === 'administrador';
    }

    ngOnInit(): void {
        this.cargarHospedajes();
        this.cargarHabitaciones();
    }

    cargarHabitaciones(): void {
        const offset = this.paginaActual * this.limite;

        this.cargando = true;
        this.cdr.markForCheck();

        this.habitacionesService
            .obtenerHabitaciones(offset, this.limite, this.filtros)
            .subscribe({
                next: (respuesta) => {
                    this.habitaciones = respuesta.data ?? [];
                    this.totalHabitaciones = respuesta.pagination?.total ?? 0;
                    this.cargando = false;

                    this.cdr.markForCheck();
                },
                error: (error) => {
                    console.error('Error al consultar habitaciones:', error);

                    this.habitaciones = [];
                    this.totalHabitaciones = 0;
                    this.cargando = false;

                    this.cdr.markForCheck();

                    alert('No se pudieron cargar las habitaciones.');
                }
            });
    }

    cargarHospedajes(): void {
        this.hospedajesService.obtenerHospedajes(0, 100).subscribe({
            next: (respuesta) => {
                const lista = respuesta.data ?? [];

                this.hospedajes = lista.filter(
                    (hospedaje: any) => hospedaje.estado === 'activo'
                );

                this.cdr.markForCheck();
            },
            error: (error) => {
                console.error('Error al cargar hospedajes:', error);
                this.cdr.markForCheck();
            }
        });
    }

    actualizarFiltro(
        campo: keyof FiltrosHabitacion,
        event: Event
    ): void {
        const valor = (event.target as HTMLInputElement | HTMLSelectElement).value;

        this.filtros[campo] = valor;
        this.cdr.markForCheck();
    }

    aplicarFiltros(): void {
        this.paginaActual = 0;
        this.cargarHabitaciones();
    }

    limpiarFiltros(): void {
        this.filtros = {
            numero: '',
            tipo: '',
            id_hospedaje: '',
            estado: ''
        };

        this.paginaActual = 0;
        this.cdr.markForCheck();
        this.cargarHabitaciones();
    }

    cambiarPagina(direccion: number): void {
        const nuevaPagina = this.paginaActual + direccion;

        const totalPaginas = Math.ceil(
            this.totalHabitaciones / this.limite
        );

        if (nuevaPagina < 0 || nuevaPagina >= totalPaginas) {
            return;
        }

        this.paginaActual = nuevaPagina;
        this.cdr.markForCheck();
        this.cargarHabitaciones();
    }

    get puedeRetroceder(): boolean {
        return this.paginaActual > 0;
    }

    get puedeAvanzar(): boolean {
        return (this.paginaActual + 1) * this.limite < this.totalHabitaciones;
    }

    nuevaHabitacion(): void {
        const dialogRef = this.dialog.open(HabitacionesForm, {
            width: '750px',
            maxWidth: '95vw',
            maxHeight: '90vh',
            data: {
                title: 'Registrar habitación'
            }
        });

        dialogRef.afterClosed().subscribe(resultado => {
            if (!resultado) return;

            this.habitacionesService.crearHabitacion(resultado).subscribe({
                next: () => {
                    alert('Habitación registrada correctamente.');
                    this.cargarHabitaciones();
                },
                error: (error) => {
                    console.error('Error al registrar habitación:', error);
                    alert(error.error?.error ?? 'No se pudo registrar la habitación.');
                }
            });
        });
    }

    editarHabitacion(habitacion: any): void {
        const dialogRef = this.dialog.open(HabitacionesForm, {
            width: '750px',
            maxWidth: '95vw',
            maxHeight: '90vh',
            data: {
                title: 'Editar habitación',
                data: habitacion
            }
        });

        dialogRef.afterClosed().subscribe(resultado => {
            if (!resultado) return;

            this.habitacionesService.actualizarHabitacion(
                habitacion.id_habitacion,
                resultado
            ).subscribe({
                next: () => {
                    alert('Habitación actualizada correctamente.');
                    this.cargarHabitaciones();
                },
                error: (error) => {
                    console.error('Error al actualizar habitación:', error);
                    alert(error.error?.error ?? 'No se pudo actualizar la habitación.');
                }
            });
        });
    }

    eliminarHabitacion(habitacion: any): void {
        const confirmar = confirm(
            `¿Deseas eliminar la habitación ${habitacion.numero}?`
        );

        if (!confirmar) return;

        this.habitacionesService
            .eliminarHabitacion(habitacion.id_habitacion)
            .subscribe({
                next: () => {
                    alert('Habitación eliminada correctamente.');

                    if (this.habitaciones.length === 1 && this.paginaActual > 0) {
                        this.paginaActual--;
                    }

                    this.cargarHabitaciones();
                },
                error: (error) => {
                    console.error('Error al eliminar habitación:', error);
                    alert(error.error?.error ?? 'No se pudo eliminar la habitación.');
                }
            });
    }

    get totalPaginas(): number {
        return Math.ceil(this.totalHabitaciones / this.limite);
    }

    get desde(): number {
        return this.totalHabitaciones === 0
            ? 0
            : this.paginaActual * this.limite + 1;
    }

    get hasta(): number {
        return Math.min(
            (this.paginaActual + 1) * this.limite,
            this.totalHabitaciones
        );
    }
}
