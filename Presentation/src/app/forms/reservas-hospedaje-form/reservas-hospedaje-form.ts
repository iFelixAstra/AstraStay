import { Component, inject, OnInit, signal, ChangeDetectorRef } from '@angular/core';
import { MAT_DIALOG_DATA, MatDialogModule, MatDialogRef } from '@angular/material/dialog';
import { MatButtonModule } from '@angular/material/button';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { FormRoot, FormField, form, required, validate } from '@angular/forms/signals';
import { HttpClient } from '@angular/common/http';
import { HospedajesService } from '../../core/services/hospedajes.service';
import { ReservasHospedajeService } from '../../core/services/reservas-hospedaje.service';
import { AuthService } from '../../core/services/auth.service';
import { API_BASE_URL } from '../../core/config/api-url';

interface ReservaHospedajeInput {
    id_reserva_hospedaje?: number;
    id_usuario: string;
    id_hospedaje: string;
    id_habitacion: string;
    fecha_entrada: string;
    fecha_salida: string;
    cantidad_personas: number;
    observaciones: string;
}

@Component({
    selector: 'app-reservas-hospedaje-form',
    imports: [
        MatDialogModule,
        MatButtonModule,
        MatFormFieldModule,
        MatInputModule,
        FormRoot,
        FormField
    ],
    templateUrl: './reservas-hospedaje-form.html',
    styleUrl: './reservas-hospedaje-form.css'
})
export class ReservasHospedajeForm implements OnInit {

    dialogRef = inject(MatDialogRef<ReservasHospedajeForm>);
    readonly data = inject<any>(MAT_DIALOG_DATA);

    private http = inject(HttpClient);
    private hospedajesService = inject(HospedajesService);
    private reservasService = inject(ReservasHospedajeService);
    private authService = inject(AuthService);
    private cdr = inject(ChangeDetectorRef);

    titulo = 'Registrar reserva';

    readonly isEditing = this.data?.data !== undefined;

    usuarios: any[] = [];
    hospedajes: any[] = [];
    habitaciones: any[] = [];

    cargandoHabitaciones = false;
    buscandoHabitaciones = false;
    errorDisponibilidad = '';

    readonly esAdministrador =
        this.authService.usuarioActual()?.rol === 'administrador';

    readonly fechaMinima = this.obtenerFechaActual();

    objReserva = signal<ReservaHospedajeInput>({
        id_usuario: '',
        id_hospedaje: '',
        id_habitacion: '',
        fecha_entrada: '',
        fecha_salida: '',
        cantidad_personas: 1,
        observaciones: ''
    });

    frmReserva = form(this.objReserva, (s) => {

        if (this.esAdministrador) {
            required(s.id_usuario, {
                message: 'Debes seleccionar un cliente.'
            });
        }

        required(s.id_hospedaje, {
            message: 'Debes seleccionar un hospedaje.'
        });

        required(s.id_habitacion, {
            message: 'Debes seleccionar una habitación disponible.'
        });

        required(s.fecha_entrada, {
            message: 'La fecha de entrada es obligatoria.'
        });

        validate(s.fecha_entrada, ctx => {
            const fecha = ctx.value();

            if (!fecha) return null;

            return fecha >= this.fechaMinima
                ? null
                : {
                    kind: 'invalid',
                    message: 'La fecha de entrada no puede ser anterior a hoy.'
                };
        });

        required(s.fecha_salida, {
            message: 'La fecha de salida es obligatoria.'
        });

        validate(s.fecha_salida, ctx => {
            const entrada = this.objReserva().fecha_entrada;
            const salida = ctx.value();

            if (!entrada || !salida) return null;

            return salida > entrada
                ? null
                : {
                    kind: 'invalid',
                    message: 'La salida debe ser posterior a la entrada.'
                };
        });

        required(s.cantidad_personas, {
            message: 'La cantidad de personas es obligatoria.'
        });

        validate(s.cantidad_personas, ctx =>
            Number.isInteger(ctx.value()) && ctx.value() > 0
                ? null
                : {
                    kind: 'invalid',
                    message: 'Ingresa una cantidad válida de personas.'
                }
        );

    }, {
        submission: {
            action: async () => {
                const reserva = this.objReserva();

                const habitacion = this.habitaciones.find(
                    h => Number(h.id_habitacion) === Number(reserva.id_habitacion)
                );

                if (!habitacion) {
                    this.errorDisponibilidad =
                        'Debes seleccionar una habitación disponible.';
                    return;
                }

                const noches = this.calcularNoches(
                    reserva.fecha_entrada,
                    reserva.fecha_salida
                );

                if (noches <= 0) return;

                const usuarioActual = this.authService.usuarioActual();

                const idUsuario = this.esAdministrador
                    ? Number(reserva.id_usuario)
                    : Number(usuarioActual?.id_usuario);

                if (!idUsuario || idUsuario <= 0) {
                    this.errorDisponibilidad =
                        'No fue posible identificar al cliente.';
                    return;
                }

                const resultado: any = {
                    id_usuario: idUsuario,
                    id_habitacion: Number(reserva.id_habitacion),
                    fecha_entrada: reserva.fecha_entrada,
                    fecha_salida: reserva.fecha_salida,
                    cantidad_personas: Number(reserva.cantidad_personas),
                    precio_total: Number(
                        (noches * Number(habitacion.precio_noche)).toFixed(2)
                    ),
                    observaciones: reserva.observaciones
                };

                if (this.isEditing) {
                    resultado.id_reserva_hospedaje =
                        reserva.id_reserva_hospedaje;
                }

                this.dialogRef.close(resultado);
            }
        }
    });

    ngOnInit(): void {

        if (this.isEditing) {
            this.titulo = 'Editar reserva';

            const reserva = this.data.data;

            this.objReserva.set({
                id_reserva_hospedaje: reserva.id_reserva_hospedaje,
                id_usuario: String(reserva.id_usuario),
                id_hospedaje: '',
                id_habitacion: String(reserva.id_habitacion),
                fecha_entrada: reserva.fecha_entrada?.slice(0, 10) ?? '',
                fecha_salida: reserva.fecha_salida?.slice(0, 10) ?? '',
                cantidad_personas: Number(reserva.cantidad_personas),
                observaciones: reserva.observaciones ?? ''
            });
        } else if (!this.esAdministrador) {
            const usuario = this.authService.usuarioActual();

            this.objReserva.update(reserva => ({
                ...reserva,
                id_usuario: String(usuario?.id_usuario ?? '')
            }));
        }

        this.cargarHospedajes();

        if (this.esAdministrador) {
            this.cargarUsuarios();
        }
    }

    cargarHospedajes(): void {

        this.hospedajesService.obtenerHospedajes(0, 100).subscribe({
            next: respuesta => {

                const resultado = respuesta.data ?? [];

                this.hospedajes = resultado.filter(
                    (hospedaje: any) =>
                        hospedaje.estado?.toLowerCase() === 'activo'
                );

                if (this.isEditing) {
                    this.cargarHabitacionActual();
                }

                this.cdr.markForCheck();
            },
            error: error => {
                console.error('Error al cargar los hospedajes:', error);
                this.cdr.markForCheck();
            }
        });
    }

    cargarUsuarios(): void {

        this.http.get<any>(
            `${API_BASE_URL}/usuarios/filter/0/100`
        ).subscribe({
            next: respuesta => {

                const resultado = respuesta.data ?? [];

                this.usuarios = resultado.filter(
                    (usuario: any) =>
                        usuario.estado?.toLowerCase() === 'activo' &&
                        usuario.rol?.toLowerCase() === 'cliente'
                );

                this.cdr.markForCheck();
            },
            error: error => {
                console.error('Error al cargar los usuarios:', error);
                this.cdr.markForCheck();
            }
        });
    }

    cargarHabitacionActual(): void {

        const idHabitacion = Number(this.data.data.id_habitacion);

        this.http.get<any>(
            `${API_BASE_URL}/habitaciones/filter/0/100`
        ).subscribe({
            next: respuesta => {

                const habitaciones = respuesta.data ?? [];

                const actual = habitaciones.find(
                    (h: any) => Number(h.id_habitacion) === idHabitacion
                );

                if (!actual) {
                    this.cdr.markForCheck();
                    return;
                }

                this.objReserva.update(reserva => ({
                    ...reserva,
                    id_hospedaje: String(actual.id_hospedaje)
                }));

                this.consultarHabitacionesDisponibles();

                this.cdr.markForCheck();
            },
            error: error => {
                console.error('Error al recuperar la habitación actual:', error);
                this.cdr.markForCheck();
            }
        });
    }

    consultarHabitacionesDisponibles(): void {

        const reserva = this.objReserva();

        this.habitaciones = [];
        this.errorDisponibilidad = '';

        if (
            !reserva.id_hospedaje ||
            !reserva.fecha_entrada ||
            !reserva.fecha_salida ||
            !Number.isInteger(reserva.cantidad_personas) ||
            reserva.cantidad_personas <= 0
        ) {
            this.cdr.markForCheck();
            return;
        }

        if (
            reserva.fecha_entrada < this.fechaMinima ||
            reserva.fecha_salida <= reserva.fecha_entrada
        ) {
            this.cdr.markForCheck();
            return;
        }

        this.buscandoHabitaciones = true;
        this.cdr.markForCheck();

        this.reservasService.obtenerHabitacionesDisponibles({
            id_hospedaje: Number(reserva.id_hospedaje),
            cantidad_personas: Number(reserva.cantidad_personas),
            fecha_entrada: reserva.fecha_entrada,
            fecha_salida: reserva.fecha_salida
        }).subscribe({
            next: respuesta => {

                this.habitaciones = respuesta.data ?? [];

                // Al editar, la habitación actual puede no aparecer
                // porque la disponibilidad excluye las reservas confirmadas.
                if (this.isEditing) {
                    this.agregarHabitacionActualSiCorresponde();
                }

                if (this.habitaciones.length === 0) {
                    this.errorDisponibilidad =
                        'No hay habitaciones disponibles para los criterios seleccionados.';
                }

                this.buscandoHabitaciones = false;
                this.cdr.markForCheck();
            },
            error: error => {

                console.error(
                    'Error al consultar habitaciones disponibles:',
                    error
                );

                this.habitaciones = [];

                this.errorDisponibilidad =
                    error.error?.error ??
                    'No fue posible consultar la disponibilidad.';

                this.buscandoHabitaciones = false;
                this.cdr.markForCheck();
            }
        });
    }

    agregarHabitacionActualSiCorresponde(): void {

        const idActual = Number(this.data.data.id_habitacion);

        const yaExiste = this.habitaciones.some(
            h => Number(h.id_habitacion) === idActual
        );

        if (yaExiste) return;

        this.http.get<any>(
            `${API_BASE_URL}/habitaciones/filter/0/100`
        ).subscribe({
            next: respuesta => {

                const actual = (respuesta.data ?? []).find(
                    (h: any) =>
                        Number(h.id_habitacion) === idActual
                );

                if (
                    actual &&
                    actual.estado?.toLowerCase() === 'disponible' &&
                    Number(actual.capacidad) >=
                    Number(this.objReserva().cantidad_personas) &&
                    Number(actual.id_hospedaje) ===
                    Number(this.objReserva().id_hospedaje)
                ) {
                    this.habitaciones = [
                        ...this.habitaciones,
                        actual
                    ];
                }

                this.cdr.markForCheck();
            },
            error: error => {
                console.error('Error al recuperar la habitación:', error);
                this.cdr.markForCheck();
            }
        });
    }

    calcularNoches(entrada: string, salida: string): number {

        if (!entrada || !salida) return 0;

        const fechaEntrada = new Date(`${entrada}T00:00:00`);
        const fechaSalida = new Date(`${salida}T00:00:00`);

        const diferencia =
            fechaSalida.getTime() - fechaEntrada.getTime();

        return Math.round(diferencia / (1000 * 60 * 60 * 24));
    }

    obtenerFechaActual(): string {
        const fecha = new Date();

        const anio = fecha.getFullYear();
        const mes = String(fecha.getMonth() + 1).padStart(2, '0');
        const dia = String(fecha.getDate()).padStart(2, '0');

        return `${anio}-${mes}-${dia}`;
    }

    obtenerPrecioTotal(): number {

        const reserva = this.objReserva();

        const habitacion = this.habitaciones.find(
            h => Number(h.id_habitacion) === Number(reserva.id_habitacion)
        );

        if (!habitacion) return 0;

        const noches = this.calcularNoches(
            reserva.fecha_entrada,
            reserva.fecha_salida
        );

        return noches * Number(habitacion.precio_noche);
    }
}
