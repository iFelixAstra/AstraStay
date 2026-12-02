import { Component, OnInit, ChangeDetectorRef, inject } from '@angular/core';
import { DatePipe } from '@angular/common';
import { MatDialog, MatDialogModule } from '@angular/material/dialog';

import {
    SalidasService,
    FiltrosSalida
} from '../../core/services/salidas.service';

import { ToursService } from '../../core/services/tours.service';
import { AuthService } from '../../core/services/auth.service';
import { SalidasForm } from '../../forms/salidas-form/salidas-form';

@Component({
    selector: 'app-salidas',
    imports: [DatePipe, MatDialogModule],
    templateUrl: './salidas.html',
    styleUrl: './salidas.css'
})
export class Salidas implements OnInit {

    private readonly dialog = inject(MatDialog);
    private readonly cdr = inject(ChangeDetectorRef);

    constructor(
        private salidasService: SalidasService,
        private toursService: ToursService,
        public authService: AuthService
    ) {}

    salidas: any[] = [];
    tours: any[] = [];

    paginaActual = 0;
    limite = 10;
    totalSalidas = 0;
    cargando = false;

    filtros: FiltrosSalida = {
        id_tour: '',
        estado: '',
        fecha: ''
    };

    get esAdministrador(): boolean {
        return this.authService.usuarioActual()?.rol === 'administrador';
    }

    ngOnInit(): void {
        this.cargarTours();
        this.cargarSalidas();
    }

    cargarSalidas(): void {
        const offset = this.paginaActual * this.limite;

        this.cargando = true;
        this.cdr.markForCheck();

        this.salidasService
            .obtenerSalidas(offset, this.limite, this.filtros)
            .subscribe({
                next: (respuesta) => {
                    this.salidas = (respuesta.data ?? []).map((salida) => ({
                        ...salida,
                        tour: this.obtenerNombreTour(salida.id_tour)
                    }));

                    this.totalSalidas = respuesta.pagination?.total ?? 0;
                    this.cargando = false;

                    this.cdr.markForCheck();
                },
                error: (error) => {
                    console.error('Error al consultar salidas:', error);

                    this.salidas = [];
                    this.totalSalidas = 0;
                    this.cargando = false;

                    this.cdr.markForCheck();

                    alert(error.error?.error ?? 'No se pudieron cargar las salidas.');
                }
            });
    }

    cargarTours(): void {
        this.toursService.obtenerTours(0, 100).subscribe({
            next: (respuesta) => {
                this.tours = respuesta.data ?? [];

                this.salidas = this.salidas.map(salida => ({
                    ...salida,
                    tour: this.obtenerNombreTour(salida.id_tour)
                }));

                this.cdr.markForCheck();
            },
            error: (error) => {
                console.error('Error al cargar los tours:', error);
                this.cdr.markForCheck();
            }
        });
    }

    obtenerNombreTour(idTour: number): string {
        return this.tours.find(
            tour => Number(tour.id_tour) === Number(idTour)
        )?.nombre ?? `Tour #${idTour}`;
    }

    actualizarFiltro(
        campo: keyof FiltrosSalida,
        event: Event
    ): void {
        const valor = (event.target as HTMLInputElement | HTMLSelectElement).value;

        this.filtros[campo] = valor;
        this.cdr.markForCheck();
    }

    aplicarFiltros(): void {
        this.paginaActual = 0;
        this.cargarSalidas();
    }

    limpiarFiltros(): void {
        this.filtros = {
            id_tour: '',
            estado: '',
            fecha: ''
        };

        this.paginaActual = 0;
        this.cdr.markForCheck();
        this.cargarSalidas();
    }

    cambiarPagina(direccion: number): void {
        const nuevaPagina = this.paginaActual + direccion;

        const totalPaginas = Math.ceil(
            this.totalSalidas / this.limite
        );

        if (nuevaPagina < 0 || nuevaPagina >= totalPaginas) {
            return;
        }

        this.paginaActual = nuevaPagina;
        this.cdr.markForCheck();
        this.cargarSalidas();
    }

    get puedeRetroceder(): boolean {
        return this.paginaActual > 0;
    }

    get puedeAvanzar(): boolean {
        return (this.paginaActual + 1) * this.limite < this.totalSalidas;
    }

    nuevoSalida(): void {
        const dialogRef = this.dialog.open(SalidasForm, {
            width: '750px',
            maxWidth: '95vw',
            maxHeight: '90vh',
            data: {
                title: 'Registrar salida'
            }
        });

        dialogRef.afterClosed().subscribe(resultado => {
            if (!resultado) return;

            this.salidasService.crearSalida(resultado).subscribe({
                next: () => {
                    alert('Salida registrada correctamente.');
                    this.paginaActual = 0;
                    this.cargarSalidas();
                },
                error: (error) => {
                    console.error('Error al registrar la salida:', error);
                    alert(error.error?.error ?? 'No se pudo registrar la salida.');
                }
            });
        });
    }

    editarSalida(salida: any): void {
        const dialogRef = this.dialog.open(SalidasForm, {
            width: '750px',
            maxWidth: '95vw',
            maxHeight: '90vh',
            data: {
                title: 'Editar salida',
                data: salida
            }
        });

        dialogRef.afterClosed().subscribe(resultado => {
            if (!resultado) return;

            this.salidasService.actualizarSalida(
                salida.id_salida,
                resultado
            ).subscribe({
                next: () => {
                    alert('Salida actualizada correctamente.');
                    this.cargarSalidas();
                },
                error: (error) => {
                    console.error('Error al actualizar la salida:', error);
                    alert(error.error?.error ?? 'No se pudo actualizar la salida.');
                }
            });
        });
    }

    cancelarSalida(salida: any): void {
        const confirmar = confirm(
            `¿Deseas cancelar la salida de "${salida.tour}"? También se cancelarán sus reservas pendientes.`
        );

        if (!confirmar) return;

        this.salidasService.cancelarSalida(salida.id_salida).subscribe({
            next: () => {
                alert('Salida cancelada correctamente.');
                this.cargarSalidas();
            },
            error: (error) => {
                console.error('Error al cancelar la salida:', error);
                alert(error.error?.error ?? 'No se pudo cancelar la salida.');
            }
        });
    }

    eliminarSalida(salida: any): void {
        const confirmar = confirm(
            `¿Deseas eliminar la salida de "${salida.tour}"?`
        );

        if (!confirmar) return;

        this.salidasService.eliminarSalida(salida.id_salida).subscribe({
            next: () => {
                alert('Salida eliminada correctamente.');

                if (this.salidas.length === 1 && this.paginaActual > 0) {
                    this.paginaActual--;
                }

                this.cargarSalidas();
            },
            error: (error) => {
                console.error('Error al eliminar la salida:', error);
                alert(error.error?.error ?? 'No se pudo eliminar la salida.');
            }
        });
    }

    get totalPaginas(): number {
        return Math.ceil(this.totalSalidas / this.limite);
    }

    get desde(): number {
        return this.totalSalidas === 0
            ? 0
            : this.paginaActual * this.limite + 1;
    }

    get hasta(): number {
        return Math.min(
            (this.paginaActual + 1) * this.limite,
            this.totalSalidas
        );
    }
}
