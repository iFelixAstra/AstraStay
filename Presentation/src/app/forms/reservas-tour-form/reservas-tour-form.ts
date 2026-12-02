import { AuthService } from '../../core/services/auth.service';
import { Component, inject, OnInit, signal, ChangeDetectorRef } from '@angular/core';
import { MAT_DIALOG_DATA, MatDialogModule, MatDialogRef } from '@angular/material/dialog';
import { MatButtonModule } from '@angular/material/button';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { FormRoot, FormField, form, required, validate } from '@angular/forms/signals';
import { HttpClient } from '@angular/common/http';
import { API_BASE_URL } from '../../core/config/api-url';

interface ReservaTourInput {
    id_reserva_tour?: number;
    id_usuario: string;
    id_reserva_hospedaje: string;
    id_salida: string;
    cantidad_personas: number;
}

@Component({
    selector: 'app-reservas-tour-form',
    imports: [
        MatDialogModule,
        MatButtonModule,
        MatFormFieldModule,
        MatInputModule,
        FormRoot,
        FormField
    ],
    templateUrl: './reservas-tour-form.html',
    styleUrl: './reservas-tour-form.css'
})
export class ReservasTourForm implements OnInit {

    private authService = inject(AuthService);
    readonly esAdministrador =
        this.authService.usuarioActual()?.rol === 'administrador';

    usuarios: any[] = [];

    dialogRef = inject(MatDialogRef<ReservasTourForm>);
    readonly data = inject<any>(MAT_DIALOG_DATA);

    private http = inject(HttpClient);
    private cdr = inject(ChangeDetectorRef);

    titulo = 'Registrar reserva de tour';

    readonly isEditing = this.data?.data !== undefined;

    reservasHospedaje: any[] = [];
    salidas: any[] = [];

    buscandoSalidas = false;
    errorSalidas = '';

    private consultaSalidas = 0;

    objReserva = signal<ReservaTourInput>({
        id_usuario: '',
        id_reserva_hospedaje: '',
        id_salida: '',
        cantidad_personas: 1
    });

    frmReserva = form(this.objReserva, (s) => {

        if (this.esAdministrador) {
            required(s.id_usuario, {
                message: 'Debes seleccionar un cliente.'
            });
        }

        required(s.id_reserva_hospedaje, {
            message: 'Debes seleccionar una reserva de hospedaje.'
        });

        required(s.id_salida, {
            message: 'Debes seleccionar una salida disponible.'
        });

        required(s.cantidad_personas, {
            message: 'La cantidad de personas es obligatoria.'
        });

        validate(s.cantidad_personas, ctx => {

            const cantidad = ctx.value();

            if (
                !Number.isInteger(cantidad) ||
                cantidad <= 0
            ) {
                return {
                    kind: 'invalid',
                    message: 'Ingresa una cantidad válida de personas.'
                };
            }

            const salida = this.obtenerSalidaSeleccionada();

            if (
                salida &&
                cantidad > this.cuposDisponiblesSeleccionada
            ) {
                return {
                    kind: 'invalid',
                    message: `La salida solamente tiene ${this.cuposDisponiblesSeleccionada} cupos disponibles.`
                };
            }

            return null;
        });

    }, {
        submission: {
            action: async () => {

                const reserva = this.objReserva();

                const salida = this.obtenerSalidaSeleccionada();

                if (!salida) {
                    this.errorSalidas =
                        'Debes seleccionar una salida disponible.';

                    this.cdr.markForCheck();
                    return;
                }

                const cantidad = Number(reserva.cantidad_personas);

                if (
                    !Number.isInteger(cantidad) ||
                    cantidad <= 0 ||
                    cantidad > this.cuposDisponiblesSeleccionada
                ) {
                    return;
                }

                const resultado: any = {
                    id_reserva_hospedaje:
                        Number(reserva.id_reserva_hospedaje),

                    id_salida:
                        Number(reserva.id_salida),

                    cantidad_personas: cantidad
                };

                if (this.isEditing) {
                    resultado.id_reserva_tour =
                        reserva.id_reserva_tour;
                }

                this.dialogRef.close(resultado);
            }
        }
    });

    ngOnInit(): void {

        if (this.isEditing) {

            this.titulo = 'Editar reserva de tour';

            const reserva = this.data.data;

            this.objReserva.set({
                id_reserva_tour: reserva.id_reserva_tour,
                id_usuario: String(reserva.id_usuario),
                id_reserva_hospedaje:
                    String(reserva.id_reserva_hospedaje),
                id_salida: String(reserva.id_salida),
                cantidad_personas:
                    Number(reserva.cantidad_personas)
            });

        } else if (!this.esAdministrador) {

            const usuario = this.authService.usuarioActual();

            this.objReserva.update(reserva => ({
                ...reserva,
                id_usuario: String(usuario?.id_usuario ?? '')
            }));
        }

        if (this.esAdministrador) {
            this.cargarUsuarios();

            if (this.isEditing) {
                this.cargarReservasHospedaje();
            }
        } else {
            this.cargarReservasHospedaje();
        }
    }

    cargarReservasHospedaje(): void {

        const params: any = {};

        if (this.esAdministrador) {

            const idUsuario = this.objReserva().id_usuario;

            if (!idUsuario) {
                this.reservasHospedaje = [];
                this.cdr.markForCheck();
                return;
            }

            params.id_usuario = idUsuario;
        }

        this.http.get<any>(
            `${API_BASE_URL}/reservas-hospedaje/filter/0/100`,
            { params }
        ).subscribe({

            next: respuesta => {

                const resultado = Array.isArray(respuesta.data)
                    ? respuesta.data
                    : [];

                this.reservasHospedaje = resultado.filter(
                    (reserva: any) =>
                        reserva.estado?.toLowerCase() === 'confirmada'
                );

                if (this.isEditing) {

                    const idActual =
                        Number(this.data.data.id_reserva_hospedaje);

                    const existe = this.reservasHospedaje.some(
                        reserva =>
                            Number(reserva.id_reserva_hospedaje) === idActual
                    );

                    if (!existe) {
                        this.objReserva.update(reserva => ({
                            ...reserva,
                            id_reserva_hospedaje: '',
                            id_salida: ''
                        }));
                    }
                }

                this.cdr.markForCheck();

                if (this.objReserva().id_reserva_hospedaje) {
                    this.cargarSalidas();
                }
            },

            error: error => {

                console.error(
                    'Error al cargar las reservas de hospedaje:',
                    error
                );

                this.reservasHospedaje = [];
                this.cdr.markForCheck();
            }
        });
    }

    cambiarReservaHospedaje(): void {

        this.objReserva.update(reserva => ({
            ...reserva,
            id_salida: ''
        }));

        this.salidas = [];
        this.errorSalidas = '';

        this.cargarSalidas();
    }

    cargarSalidas(): void {

        const idReserva =
            this.objReserva().id_reserva_hospedaje;

        this.salidas = [];
        this.errorSalidas = '';

        const consultaActual = ++this.consultaSalidas;

        if (!idReserva) {
            this.buscandoSalidas = false;
            this.cdr.markForCheck();
            return;
        }

        this.buscandoSalidas = true;
        this.cdr.markForCheck();

        const params: any = {
            id_reserva_hospedaje: idReserva
        };

        if (this.isEditing) {
            params.id_reserva_tour =
                this.data.data.id_reserva_tour;
        }

        this.http.get<any>(
            `${API_BASE_URL}/salidas-tour/filter/0/100`,
            { params }
        ).subscribe({

            next: respuesta => {

                if (consultaActual !== this.consultaSalidas) {
                    return;
                }

                const resultado = Array.isArray(respuesta.data)
                    ? respuesta.data
                    : [];

                this.salidas = resultado
                    .filter((salida: any) => {

                        if (
                            salida.estado?.toLowerCase() !== 'programada'
                        ) {
                            return false;
                        }

                        let cupos = Number(
                            salida.cupos_disponibles ?? 0
                        );

                        if (
                            this.isEditing &&
                            Number(salida.id_salida) ===
                            Number(this.data.data.id_salida)
                        ) {
                            cupos += Number(
                                this.data.data.cantidad_personas
                            );
                        }

                        return cupos > 0;
                    })
                    .map((salida: any) => {

                        let cupos = Number(
                            salida.cupos_disponibles ?? 0
                        );

                        if (
                            this.isEditing &&
                            Number(salida.id_salida) ===
                            Number(this.data.data.id_salida)
                        ) {
                            cupos += Number(
                                this.data.data.cantidad_personas
                            );
                        }

                        return {
                            ...salida,
                            cupos_disponibles: cupos
                        };
                    });

                const idSalidaActual =
                    this.objReserva().id_salida;

                if (
                    idSalidaActual &&
                    !this.salidas.some(
                        salida =>
                            Number(salida.id_salida) ===
                            Number(idSalidaActual)
                    )
                ) {
                    this.objReserva.update(reserva => ({
                        ...reserva,
                        id_salida: ''
                    }));
                }

                this.buscandoSalidas = false;
                this.cdr.markForCheck();
            },

            error: error => {

                if (consultaActual !== this.consultaSalidas) {
                    return;
                }

                console.error(
                    'Error al cargar las salidas disponibles:',
                    error
                );

                this.salidas = [];

                this.errorSalidas =
                    error.error?.error ??
                    'No fue posible consultar las salidas disponibles.';

                this.buscandoSalidas = false;
                this.cdr.markForCheck();
            }
        });
    }

    obtenerSalidaSeleccionada(): any | undefined {

        const idSalida = Number(this.objReserva().id_salida);

        return this.salidas.find(
            salida => Number(salida.id_salida) === idSalida
        );
    }

    get salidaSeleccionada(): any | undefined {
        return this.obtenerSalidaSeleccionada();
    }

    get cuposDisponiblesSeleccionada(): number {

        const salida = this.obtenerSalidaSeleccionada();

        return salida
            ? Number(salida.cupos_disponibles)
            : 0;
    }

    obtenerErrorParticipantes(): string {

        const cantidad = this.objReserva().cantidad_personas;

        if (
            !Number.isInteger(cantidad) ||
            cantidad <= 0
        ) {
            return 'Ingresa una cantidad válida de personas.';
        }

        return `La salida solamente tiene ${this.cuposDisponiblesSeleccionada} cupos disponibles.`;
    }

    cargarUsuarios(): void {

        this.http.get<any>(
            `${API_BASE_URL}/usuarios/filter/0/100`
        ).subscribe({

            next: respuesta => {

                this.usuarios = (respuesta.data ?? []).filter(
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

    cambiarCliente(): void {

        this.objReserva.update(reserva => ({
            ...reserva,
            id_reserva_hospedaje: '',
            id_salida: ''
        }));

        this.salidas = [];
        this.reservasHospedaje = [];
        this.errorSalidas = '';

        this.cargarReservasHospedaje();
    }


    formatearFechaHora(fecha: string): string {

        if (!fecha) return '';

        const fechaLocal = new Date(
            fecha.replace(' ', 'T')
        );

        if (isNaN(fechaLocal.getTime())) {
            return fecha;
        }

        return new Intl.DateTimeFormat('es-CR', {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
            hour12: true
        }).format(fechaLocal);
    }
}
