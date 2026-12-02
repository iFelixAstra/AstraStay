import { Component, OnInit, inject, ChangeDetectorRef } from '@angular/core';
import { CurrencyPipe, DatePipe } from '@angular/common';
import { MatDialog, MatDialogModule } from '@angular/material/dialog';
import { ReservasHospedajeService, FiltrosReservaHospedaje } from '../../core/services/reservas-hospedaje.service';
import { ReservasTourService, FiltrosReservaTour } from '../../core/services/reservas-tour.service';
import { AuthService } from '../../core/services/auth.service';
import { ReservasHospedajeForm } from '../../forms/reservas-hospedaje-form/reservas-hospedaje-form';
import { ReservasTourForm } from '../../forms/reservas-tour-form/reservas-tour-form';

@Component({
    selector: 'app-reservas',
    imports: [
        CurrencyPipe,
        DatePipe,
        MatDialogModule
    ],
    templateUrl: './reservas.html',
    styleUrl: './reservas.css'
})
export class Reservas implements OnInit {

    private readonly dialog = inject(MatDialog);
    private readonly cdr = inject(ChangeDetectorRef);
    readonly Math = Math;

    constructor(
        private reservasHospedajeService: ReservasHospedajeService,
        private reservasTourService: ReservasTourService,
        public authService: AuthService
    ) { }

    tabActual: 'hospedaje' | 'tours' = 'hospedaje';

    reservasHospedaje: any[] = [];
    reservasTour: any[] = [];

    paginaHospedaje = 0;
    paginaTours = 0;

    limite = 10;

    totalHospedaje = 0;
    totalTours = 0;

    cargando = false;

    filtrosHospedaje: FiltrosReservaHospedaje = {
        id_usuario: '',
        id_habitacion: '',
        estado: '',
        fecha_entrada: '',
        fecha_salida: ''
    };

    filtrosTour: FiltrosReservaTour = {
        id_usuario: '',
        id_reserva_hospedaje: '',
        id_salida: '',
        estado: ''
    };

    get esAdministrador(): boolean {
        return this.authService.usuarioActual()?.rol === 'administrador';
    }

    get esCliente(): boolean {
        return this.authService.usuarioActual()?.rol === 'cliente';
    }

    ngOnInit(): void {
        this.cargarReservasHospedaje();
    }

    cargarReservasHospedaje(): void {

        const offset = this.paginaHospedaje * this.limite;

        this.cargando = true;
        this.cdr.markForCheck();

        this.reservasHospedajeService
            .obtenerReservas(offset, this.limite, this.filtrosHospedaje)
            .subscribe({
                next: respuesta => {

                    this.reservasHospedaje = respuesta.data ?? [];
                    this.totalHospedaje = respuesta.pagination?.total ?? 0;

                    this.cargando = false;
                    this.cdr.markForCheck();
                },
                error: error => {

                    console.error(
                        'Error al consultar reservas de hospedaje:',
                        error
                    );

                    this.reservasHospedaje = [];
                    this.totalHospedaje = 0;

                    this.cargando = false;
                    this.cdr.markForCheck();

                    alert(
                        error.error?.error ??
                        'No se pudieron cargar las reservas de hospedaje.'
                    );
                }
            });
    }

    actualizarFiltroHospedaje(
        campo: keyof FiltrosReservaHospedaje,
        event: Event
    ): void {

        const valor = (event.target as HTMLInputElement).value;

        this.filtrosHospedaje[campo] = valor;
    }

    aplicarFiltrosHospedaje(): void {
        this.paginaHospedaje = 0;
        this.cargarReservasHospedaje();
    }

    limpiarFiltrosHospedaje(): void {

        this.filtrosHospedaje = {
            id_usuario: '',
            id_habitacion: '',
            estado: '',
            fecha_entrada: '',
            fecha_salida: ''
        };

        this.paginaHospedaje = 0;
        this.cargarReservasHospedaje();
    }

    cambiarPaginaHospedaje(direccion: number): void {

        const nuevaPagina = this.paginaHospedaje + direccion;

        const totalPaginas = Math.ceil(
            this.totalHospedaje / this.limite
        );

        if (nuevaPagina < 0 || nuevaPagina >= totalPaginas) {
            return;
        }

        this.paginaHospedaje = nuevaPagina;
        this.cargarReservasHospedaje();
    }

    get puedeRetrocederHospedaje(): boolean {
        return this.paginaHospedaje > 0;
    }

    get puedeAvanzarHospedaje(): boolean {
        return (this.paginaHospedaje + 1) * this.limite
            < this.totalHospedaje;
    }

    cargarReservasTour(): void {

        const offset = this.paginaTours * this.limite;

        this.cargando = true;
        this.cdr.markForCheck();

        this.reservasTourService
            .obtenerReservas(offset, this.limite, this.filtrosTour)
            .subscribe({
                next: respuesta => {

                    this.reservasTour = respuesta.data ?? [];
                    this.totalTours = respuesta.pagination?.total ?? 0;

                    this.cargando = false;
                    this.cdr.markForCheck();
                },
                error: error => {

                    console.error(
                        'Error al consultar reservas de tours:',
                        error
                    );

                    this.reservasTour = [];
                    this.totalTours = 0;

                    this.cargando = false;
                    this.cdr.markForCheck();

                    alert(
                        error.error?.error ??
                        'No se pudieron cargar las reservas de tours.'
                    );
                }
            });
    }

    actualizarFiltroTour(
        campo: keyof FiltrosReservaTour,
        event: Event
    ): void {

        const valor = (event.target as HTMLInputElement).value;

        this.filtrosTour[campo] = valor;
    }

    aplicarFiltrosTour(): void {
        this.paginaTours = 0;
        this.cargarReservasTour();
    }

    limpiarFiltrosTour(): void {

        this.filtrosTour = {
            id_usuario: '',
            id_reserva_hospedaje: '',
            id_salida: '',
            estado: ''
        };

        this.paginaTours = 0;
        this.cargarReservasTour();
    }

    cambiarPaginaTours(direccion: number): void {

        const nuevaPagina = this.paginaTours + direccion;

        const totalPaginas = Math.ceil(
            this.totalTours / this.limite
        );

        if (nuevaPagina < 0 || nuevaPagina >= totalPaginas) {
            return;
        }

        this.paginaTours = nuevaPagina;
        this.cargarReservasTour();
    }

    get puedeRetrocederTours(): boolean {
        return this.paginaTours > 0;
    }

    get puedeAvanzarTours(): boolean {
        return (this.paginaTours + 1) * this.limite
            < this.totalTours;
    }

    cambiarTab(tab: 'hospedaje' | 'tours'): void {

        if (this.tabActual === tab) {
            return;
        }

        this.tabActual = tab;

        if (tab === 'hospedaje') {
            this.cargarReservasHospedaje();
        } else {
            this.cargarReservasTour();
        }
    }

    nuevaReserva(): void {

        if (this.tabActual === 'hospedaje') {

            const dialogRef = this.dialog.open(ReservasHospedajeForm, {
                width: '750px',
                maxWidth: '95vw',
                maxHeight: '90vh',
                data: {
                    title: 'Registrar reserva de hospedaje'
                }
            });

            dialogRef.afterClosed().subscribe(resultado => {

                if (!resultado) {
                    return;
                }

                this.reservasHospedajeService
                    .crearReserva(resultado)
                    .subscribe({
                        next: () => {

                            alert(
                                'Reserva de hospedaje registrada correctamente.'
                            );

                            this.paginaHospedaje = 0;
                            this.cargarReservasHospedaje();
                        },
                        error: error => {

                            console.error(
                                'Error al registrar la reserva:',
                                error
                            );

                            alert(
                                error.error?.error ??
                                'No se pudo registrar la reserva.'
                            );
                        }
                    });
            });

        } else {

            const dialogRef = this.dialog.open(ReservasTourForm, {
                width: '750px',
                maxWidth: '95vw',
                maxHeight: '90vh',
                data: {
                    title: 'Registrar reserva de tour'
                }
            });

            dialogRef.afterClosed().subscribe(resultado => {

                if (!resultado) {
                    return;
                }

                this.reservasTourService
                    .crearReserva(resultado)
                    .subscribe({
                        next: () => {

                            alert(
                                'Reserva de tour registrada correctamente.'
                            );

                            this.paginaTours = 0;
                            this.cargarReservasTour();
                        },
                        error: error => {

                            console.error(
                                'Error al registrar la reserva de tour:',
                                error
                            );

                            alert(
                                error.error?.error ??
                                'No se pudo registrar la reserva de tour.'
                            );
                        }
                    });
            });
        }
    }

    editarReserva(reserva: any): void {

        if (!this.esAdministrador) {
            return;
        }

        if (this.tabActual === 'hospedaje') {

            const dialogRef = this.dialog.open(ReservasHospedajeForm, {
                width: '750px',
                maxWidth: '95vw',
                maxHeight: '90vh',
                data: {
                    title: 'Editar reserva',
                    data: reserva
                }
            });

            dialogRef.afterClosed().subscribe(resultado => {

                if (!resultado) {
                    return;
                }

                this.reservasHospedajeService
                    .actualizarReserva(
                        reserva.id_reserva_hospedaje,
                        resultado
                    )
                    .subscribe({
                        next: () => {

                            alert('Reserva actualizada correctamente.');
                            this.cargarReservasHospedaje();
                        },
                        error: error => {

                            console.error(
                                'Error al actualizar la reserva:',
                                error
                            );

                            alert(
                                error.error?.error ??
                                'No se pudo actualizar la reserva.'
                            );
                        }
                    });
            });

        } else {

            const dialogRef = this.dialog.open(ReservasTourForm, {
                width: '750px',
                maxWidth: '95vw',
                maxHeight: '90vh',
                data: {
                    title: 'Editar reserva de tour',
                    data: reserva
                }
            });

            dialogRef.afterClosed().subscribe(resultado => {

                if (!resultado) {
                    return;
                }

                this.reservasTourService
                    .actualizarReserva(
                        reserva.id_reserva_tour,
                        resultado
                    )
                    .subscribe({
                        next: () => {

                            alert(
                                'Reserva de tour actualizada correctamente.'
                            );

                            this.cargarReservasTour();
                        },
                        error: error => {

                            console.error(
                                'Error al actualizar la reserva de tour:',
                                error
                            );

                            alert(
                                error.error?.error ??
                                'No se pudo actualizar la reserva de tour.'
                            );
                        }
                    });
            });
        }
    }

    cancelarReserva(reserva: any): void {

        if (!confirm('¿Deseas cancelar esta reserva?')) {
            return;
        }

        if (this.tabActual === 'hospedaje') {

            this.reservasHospedajeService
                .cancelarReserva(reserva.id_reserva_hospedaje)
                .subscribe({
                    next: () => {

                        alert('Reserva cancelada correctamente.');
                        this.cargarReservasHospedaje();
                    },
                    error: error => {

                        console.error(
                            'Error al cancelar la reserva:',
                            error
                        );

                        alert(
                            error.error?.error ??
                            'No se pudo cancelar la reserva.'
                        );
                    }
                });

        } else {

            this.reservasTourService
                .cancelarReserva(reserva.id_reserva_tour)
                .subscribe({
                    next: () => {

                        alert('Reserva de tour cancelada correctamente.');
                        this.cargarReservasTour();
                    },
                    error: error => {

                        console.error(
                            'Error al cancelar la reserva de tour:',
                            error
                        );

                        alert(
                            error.error?.error ??
                            'No se pudo cancelar la reserva de tour.'
                        );
                    }
                });
        }
    }

    eliminarReserva(reserva: any): void {

        if (!this.esAdministrador || reserva.estado !== 'cancelada') {
            return;
        }

        if (!confirm('¿Deseas eliminar esta reserva cancelada?')) {
            return;
        }

        if (this.tabActual === 'hospedaje') {

            this.reservasHospedajeService
                .eliminarReserva(reserva.id_reserva_hospedaje)
                .subscribe({
                    next: () => {

                        alert('Reserva eliminada correctamente.');
                        this.cargarReservasHospedaje();
                    },
                    error: error => {

                        console.error(
                            'Error al eliminar la reserva:',
                            error
                        );

                        alert(
                            error.error?.error ??
                            'No se pudo eliminar la reserva.'
                        );
                    }
                });

        } else {

            this.reservasTourService
                .eliminarReserva(reserva.id_reserva_tour)
                .subscribe({
                    next: () => {

                        alert(
                            'Reserva de tour eliminada correctamente.'
                        );

                        this.cargarReservasTour();
                    },
                    error: error => {

                        console.error(
                            'Error al eliminar la reserva de tour:',
                            error
                        );

                        alert(
                            error.error?.error ??
                            'No se pudo eliminar la reserva de tour.'
                        );
                    }
                });
        }
    }
}
