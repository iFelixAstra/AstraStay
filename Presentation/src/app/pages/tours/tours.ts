import { Component, OnInit, ChangeDetectorRef, inject } from '@angular/core';
import { CurrencyPipe } from '@angular/common';
import { MatDialog, MatDialogModule } from '@angular/material/dialog';

import {
    ToursService,
    FiltrosTour,
    Tour
} from '../../core/services/tours.service';

import { HospedajesService } from '../../core/services/hospedajes.service';
import { AuthService } from '../../core/services/auth.service';
import { ToursForm } from '../../forms/tours-form/tours-form';

@Component({
    selector: 'app-tours',
    imports: [CurrencyPipe, MatDialogModule],
    templateUrl: './tours.html',
    styleUrl: './tours.css'
})
export class Tours implements OnInit {

    private readonly dialog = inject(MatDialog);
    private readonly cdr = inject(ChangeDetectorRef);

    constructor(
        private toursService: ToursService,
        private hospedajesService: HospedajesService,
        public authService: AuthService
    ) {}

    tours: Tour[] = [];
    hospedajes: any[] = [];

    paginaActual = 0;
    limite = 10;
    totalTours = 0;
    cargando = false;

    filtros: FiltrosTour = {
        nombre: '',
        ubicacion: '',
        id_hospedaje: '',
        estado: ''
    };

    get esAdministrador(): boolean {
        return this.authService.usuarioActual()?.rol === 'administrador';
    }

    ngOnInit(): void {
        this.cargarHospedajes();
        this.cargarTours();
    }

    cargarTours(): void {
        const offset = this.paginaActual * this.limite;

        this.cargando = true;
        this.cdr.markForCheck();

        this.toursService
            .obtenerTours(offset, this.limite, this.filtros)
            .subscribe({
                next: (respuesta) => {
                    this.tours = respuesta.data ?? [];
                    this.totalTours = respuesta.pagination?.total ?? 0;
                    this.cargando = false;

                    this.cdr.markForCheck();
                },
                error: (error) => {
                    console.error('Error al consultar tours:', error);

                    this.tours = [];
                    this.totalTours = 0;
                    this.cargando = false;

                    this.cdr.markForCheck();

                    alert('No se pudieron cargar los tours.');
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
        campo: keyof FiltrosTour,
        event: Event
    ): void {
        const valor = (
            event.target as HTMLInputElement | HTMLSelectElement
        ).value;

        this.filtros[campo] = valor;
        this.cdr.markForCheck();
    }

    aplicarFiltros(): void {
        this.paginaActual = 0;
        this.cargarTours();
    }

    limpiarFiltros(): void {
        this.filtros = {
            nombre: '',
            ubicacion: '',
            id_hospedaje: '',
            estado: ''
        };

        this.paginaActual = 0;
        this.cdr.markForCheck();
        this.cargarTours();
    }

    cambiarPagina(direccion: number): void {
        const nuevaPagina = this.paginaActual + direccion;

        const totalPaginas = Math.ceil(
            this.totalTours / this.limite
        );

        if (nuevaPagina < 0 || nuevaPagina >= totalPaginas) {
            return;
        }

        this.paginaActual = nuevaPagina;
        this.cdr.markForCheck();
        this.cargarTours();
    }

    get puedeRetroceder(): boolean {
        return this.paginaActual > 0;
    }

    get puedeAvanzar(): boolean {
        return (this.paginaActual + 1) * this.limite < this.totalTours;
    }

    formatoDuracion(minutos: number): string {
        const horas = Math.floor(minutos / 60);
        const restantes = minutos % 60;

        if (horas === 0) {
            return `${restantes} min`;
        }

        if (restantes === 0) {
            return `${horas} h`;
        }

        return `${horas} h ${restantes} min`;
    }

    nuevoTour(): void {
        const dialogRef = this.dialog.open(ToursForm, {
            width: '750px',
            maxWidth: '95vw',
            maxHeight: '90vh',
            data: {
                title: 'Registrar tour'
            }
        });

        dialogRef.afterClosed().subscribe(resultado => {
            if (!resultado) return;

            this.toursService.crearTour(resultado).subscribe({
                next: () => {
                    alert('Tour registrado correctamente.');

                    this.paginaActual = 0;
                    this.cargarTours();
                },
                error: (error) => {
                    console.error('Error al registrar tour:', error);
                    alert(error.error?.error ?? 'No se pudo registrar el tour.');
                }
            });
        });
    }

    editarTour(tour: Tour): void {
        const dialogRef = this.dialog.open(ToursForm, {
            width: '750px',
            maxWidth: '95vw',
            maxHeight: '90vh',
            data: {
                title: 'Editar tour',
                data: tour
            }
        });

        dialogRef.afterClosed().subscribe(resultado => {
            if (!resultado) return;

            this.toursService.actualizarTour(
                tour.id_tour,
                resultado
            ).subscribe({
                next: () => {
                    alert('Tour actualizado correctamente.');
                    this.cargarTours();
                },
                error: (error) => {
                    console.error('Error al actualizar tour:', error);
                    alert(error.error?.error ?? 'No se pudo actualizar el tour.');
                }
            });
        });
    }

    eliminarTour(tour: Tour): void {
        const confirmar = confirm(
            `¿Deseas eliminar el tour "${tour.nombre}"?`
        );

        if (!confirmar) return;

        this.toursService.eliminarTour(tour.id_tour).subscribe({
            next: () => {
                alert('Tour eliminado correctamente.');

                if (this.tours.length === 1 && this.paginaActual > 0) {
                    this.paginaActual--;
                }

                this.cargarTours();
            },
            error: (error) => {
                console.error('Error al eliminar tour:', error);
                alert(error.error?.error ?? 'No se pudo eliminar el tour.');
            }
        });
    }

    get totalPaginas(): number {
        return Math.ceil(this.totalTours / this.limite);
    }

    get desde(): number {
        return this.totalTours === 0
            ? 0
            : this.paginaActual * this.limite + 1;
    }

    get hasta(): number {
        return Math.min(
            (this.paginaActual + 1) * this.limite,
            this.totalTours
        );
    }
}
