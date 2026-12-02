import { Component, OnInit, ChangeDetectorRef, inject } from '@angular/core';
import { CurrencyPipe, DatePipe } from '@angular/common';
import { RouterLink } from '@angular/router';
import { HttpClient } from '@angular/common/http';
import { forkJoin, of } from 'rxjs';
import { catchError } from 'rxjs/operators';
import { HospedajesService } from '../../core/services/hospedajes.service';
import { HabitacionesService } from '../../core/services/habitaciones.service';
import { ToursService } from '../../core/services/tours.service';
import { SalidasService } from '../../core/services/salidas.service';
import { ReservasHospedajeService } from '../../core/services/reservas-hospedaje.service';
import { ReservasTourService } from '../../core/services/reservas-tour.service';
import { API_BASE_URL } from '../../core/config/api-url';

@Component({
    selector: 'app-home',
    imports: [CurrencyPipe, DatePipe, RouterLink],
    templateUrl: './home.html',
    styleUrl: './home.css'
})
export class Home implements OnInit {
    private readonly cdr = inject(ChangeDetectorRef);
    cargando = true;

    totalIngresos = 0;

    estadisticas: any[] = [];

    reservasMensuales: any[] = [];

    ingresosMensuales: any[] = [];

    reservasRecientes: any[] = [];

    proximasSalidas: any[] = [];

    private usuarios: any[] = [];
    private hospedajes: any[] = [];
    private habitaciones: any[] = [];
    private tours: any[] = [];
    private salidas: any[] = [];
    private reservasHospedaje: any[] = [];
    private reservasTour: any[] = [];

    constructor(
        private http: HttpClient,
        private hospedajesService: HospedajesService,
        private habitacionesService: HabitacionesService,
        private toursService: ToursService,
        private salidasService: SalidasService,
        private reservasHospedajeService: ReservasHospedajeService,
        private reservasTourService: ReservasTourService
    ) { }

    ngOnInit(): void {
        this.cargarDashboard();
    }

    cargarDashboard(): void {

        this.cargando = true;
        this.cdr.markForCheck();

        forkJoin({
            usuarios: this.http.get<any>(
                `${API_BASE_URL}/usuarios/filter/0/100`
            ).pipe(catchError(() => of([]))),

            hospedajes: this.hospedajesService.obtenerHospedajes(0, 100)
                .pipe(catchError(() => of([]))),

            habitaciones: this.habitacionesService.obtenerHabitaciones(0, 100)
                .pipe(catchError(() => of([]))),

            tours: this.toursService.obtenerTours(0, 100)
                .pipe(catchError(() => of([]))),

            salidas: this.salidasService.obtenerSalidas(0, 100)
                .pipe(catchError(() => of([]))),

            reservasHospedaje: this.reservasHospedajeService.obtenerReservas(0, 100)
                .pipe(catchError(() => of([]))),

            reservasTour: this.reservasTourService.obtenerReservas(0, 100)
                .pipe(catchError(() => of([])))
        }).subscribe({
            next: (respuesta) => {

                this.usuarios = this.extraerLista(respuesta.usuarios);
                this.hospedajes = this.extraerLista(respuesta.hospedajes);
                this.habitaciones = this.extraerLista(respuesta.habitaciones);
                this.tours = this.extraerLista(respuesta.tours);
                this.salidas = this.extraerLista(respuesta.salidas);
                this.reservasHospedaje = this.extraerLista(respuesta.reservasHospedaje);
                this.reservasTour = this.extraerLista(respuesta.reservasTour);

                this.actualizarEstadisticas();
                this.actualizarGraficos();
                this.actualizarReservasRecientes();
                this.actualizarProximasSalidas();

                this.cargando = false;
                this.cdr.markForCheck();
            },

            error: (error) => {
                console.error('Error al cargar el Dashboard:', error);

                this.cargando = false;
                this.cdr.markForCheck();
            }
        });
    }

    private extraerLista(respuesta: any): any[] {

        if (Array.isArray(respuesta)) {
            return respuesta;
        }

        if (Array.isArray(respuesta?.data)) {
            return respuesta.data;
        }

        if (Array.isArray(respuesta?.datos)) {
            return respuesta.datos;
        }

        if (Array.isArray(respuesta?.data?.data)) {
            return respuesta.data.data;
        }

        return [];
    }

    private actualizarEstadisticas(): void {

        const reservasActivasHospedaje = this.reservasHospedaje.filter(
            r => this.normalizar(r.estado) !== 'cancelada'
        );

        const reservasActivasTour = this.reservasTour.filter(
            r => this.normalizar(r.estado) !== 'cancelada'
        );

        this.totalIngresos = [
            ...reservasActivasHospedaje,
            ...reservasActivasTour
        ].reduce((total, reserva) => {
            return total + Number(reserva.precio_total || 0);
        }, 0);

        const disponibles = this.habitaciones.filter(
            h => this.normalizar(h.estado) === 'disponible'
        ).length;

        const salidasProgramadas = this.salidas.filter(
            s => this.normalizar(s.estado) === 'programada'
                && new Date(s.fecha_hora_inicio) >= new Date()
        ).length;

        this.estadisticas = [
            {
                titulo: 'Total de reservas',
                valor: this.reservasHospedaje.length + this.reservasTour.length,
                icono: '▦',
                clase: 'total',
                descripcion: 'Reservas registradas'
            },
            {
                titulo: 'Ingresos registrados',
                valor: this.totalIngresos,
                icono: '₡',
                clase: 'income',
                descripcion: 'Ingresos acumulados'
            },
            {
                titulo: 'Habitaciones disponibles',
                valor: disponibles,
                icono: '⌂',
                clase: 'rooms',
                descripcion: 'Habitaciones disponibles'
            },
            {
                titulo: 'Salidas programadas',
                valor: salidasProgramadas,
                icono: '◈',
                clase: 'tours',
                descripcion: 'Próximas experiencias'
            }
        ];
    }

    private actualizarGraficos(): void {

        const anioActual = new Date().getFullYear();

        const meses = [
            'Ene', 'Feb', 'Mar', 'Abr',
            'May', 'Jun', 'Jul', 'Ago',
            'Sep', 'Oct', 'Nov', 'Dic'
        ];

        const hospedajesPorMes = Array(12).fill(0);
        const toursPorMes = Array(12).fill(0);
        const ingresosPorMes = Array(12).fill(0);

        this.reservasHospedaje.forEach(reserva => {

            const fecha = new Date(`${reserva.fecha_entrada}T00:00:00`);

            if (fecha.getFullYear() === anioActual) {
                const mes = fecha.getMonth();

                hospedajesPorMes[mes]++;

                if (this.normalizar(reserva.estado) !== 'cancelada') {
                    ingresosPorMes[mes] += Number(reserva.precio_total || 0);
                }
            }
        });

        this.reservasTour.forEach(reserva => {

            const salida = this.salidas.find(
                s => Number(s.id_salida) === Number(reserva.id_salida)
            );

            if (!salida) return;

            const fecha = new Date(salida.fecha_hora_inicio);

            if (fecha.getFullYear() === anioActual) {
                const mes = fecha.getMonth();

                toursPorMes[mes]++;

                if (this.normalizar(reserva.estado) !== 'cancelada') {
                    ingresosPorMes[mes] += Number(reserva.precio_total || 0);
                }
            }
        });

        const maxReservas = Math.max(
            1,
            ...hospedajesPorMes,
            ...toursPorMes
        );

        const maxIngresos = Math.max(1, ...ingresosPorMes);

        this.reservasMensuales = meses.map((mes, i) => ({
            mes,
            hospedaje: hospedajesPorMes[i] / maxReservas * 100,
            tours: toursPorMes[i] / maxReservas * 100
        }));

        this.ingresosMensuales = meses.map((mes, i) => ({
            mes,
            valor: ingresosPorMes[i] / maxIngresos * 100
        }));
    }

    private actualizarReservasRecientes(): void {

        const recientes: any[] = [];

        this.reservasHospedaje.forEach(reserva => {

            const habitacion = this.habitaciones.find(
                h => Number(h.id_habitacion) === Number(reserva.id_habitacion)
            );

            const hospedaje = this.hospedajes.find(
                h => Number(h.id_hospedaje) === Number(habitacion?.id_hospedaje)
            );

            const usuario = this.usuarios.find(
                u => Number(u.id_usuario) === Number(reserva.id_usuario)
            );

            recientes.push({
                id: `H-${reserva.id_reserva_hospedaje}`,
                cliente: usuario
                    ? `${usuario.nombre} ${usuario.apellidos}`
                    : `Usuario #${reserva.id_usuario}`,
                tipo: 'Hospedaje',
                detalle: hospedaje?.nombre || 'Hospedaje',
                fecha: reserva.fecha_entrada,
                precio: Number(reserva.precio_total || 0),
                estado: this.formatearEstado(reserva.estado)
            });
        });

        this.reservasTour.forEach(reserva => {

            const salida = this.salidas.find(
                s => Number(s.id_salida) === Number(reserva.id_salida)
            );

            const tour = this.tours.find(
                t => Number(t.id_tour) === Number(salida?.id_tour)
            );

            const reservaHospedaje = this.reservasHospedaje.find(
                r => Number(r.id_reserva_hospedaje) === Number(reserva.id_reserva_hospedaje)
            );

            const usuario = this.usuarios.find(
                u => Number(u.id_usuario) === Number(reservaHospedaje?.id_usuario)
            );

            recientes.push({
                id: `T-${reserva.id_reserva_tour}`,
                cliente: usuario
                    ? `${usuario.nombre} ${usuario.apellidos}`
                    : `Reserva #${reserva.id_reserva_hospedaje}`,
                tipo: 'Tour',
                detalle: tour?.nombre || 'Tour',
                fecha: salida?.fecha_hora_inicio || '',
                precio: Number(reserva.precio_total || 0),
                estado: this.formatearEstado(reserva.estado)
            });
        });

        this.reservasRecientes = recientes
            .sort((a, b) => new Date(b.fecha).getTime() - new Date(a.fecha).getTime())
            .slice(0, 5);
    }

    private actualizarProximasSalidas(): void {

        const ahora = new Date();

        this.proximasSalidas = this.salidas
            .filter(s =>
                this.normalizar(s.estado) === 'programada'
                && new Date(s.fecha_hora_inicio) >= ahora
            )
            .map(salida => {

                const tour = this.tours.find(
                    t => Number(t.id_tour) === Number(salida.id_tour)
                );

                const personasReservadas = this.reservasTour
                    .filter(r =>
                        Number(r.id_salida) === Number(salida.id_salida)
                        && this.normalizar(r.estado) === 'reservada'
                    )
                    .reduce((total, r) => total + Number(r.cantidad_personas || 0), 0);

                const cupos = Number(salida.cupo_total || 0);

                return {
                    tour: tour?.nombre || `Tour #${salida.id_tour}`,
                    fecha: salida.fecha_hora_inicio,
                    hora: new Date(salida.fecha_hora_inicio).toLocaleTimeString(
                        'es-CR',
                        { hour: '2-digit', minute: '2-digit', hour12: false }
                    ),
                    cupos,
                    disponibles: Math.max(0, cupos - personasReservadas)
                };
            })
            .sort((a, b) => new Date(a.fecha).getTime() - new Date(b.fecha).getTime())
            .slice(0, 3);
    }

    private normalizar(valor: any): string {
        return String(valor ?? '').toLowerCase().trim();
    }

    private formatearEstado(estado: any): string {

        const estados: Record<string, string> = {
            pendiente: 'Pendiente',
            confirmada: 'Confirmada',
            cancelada: 'Cancelada',
            finalizada: 'Finalizada',
            reservada: 'Reservada',
            completada: 'Completada'
        };

        const clave = this.normalizar(estado);

        return estados[clave] || String(estado ?? '');
    }
}
