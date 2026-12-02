
import { Component, inject, OnInit, signal } from '@angular/core';
import { MAT_DIALOG_DATA, MatDialogModule, MatDialogRef } from '@angular/material/dialog';
import { MatButtonModule } from '@angular/material/button';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import {
    FormRoot,
    FormField,
    form,
    required,
    maxLength,
    validate
} from '@angular/forms/signals';

import { HospedajesService } from '../../core/services/hospedajes.service';

interface HabitacionCreateInput {
    id_habitacion?: number;
    id_hospedaje: string;
    numero: string;
    tipo: string;
    descripcion: string;
    capacidad: number;
    precio_noche: number;
    estado: 'disponible' | 'mantenimiento';
}

@Component({
    selector: 'app-habitaciones-form',
    imports: [
        MatDialogModule,
        MatButtonModule,
        MatFormFieldModule,
        MatInputModule,
        FormRoot,
        FormField
    ],
    templateUrl: './habitaciones-form.html',
    styleUrl: './habitaciones-form.css'
})
export class HabitacionesForm implements OnInit {

    readonly dialogRef = inject(MatDialogRef<HabitacionesForm>);
    readonly data = inject<any>(MAT_DIALOG_DATA);

    private readonly hospedajesService = inject(HospedajesService);

    titulo = 'Registrar habitación';
    readonly isEditing = this.data?.data !== undefined;

    hospedajes: any[] = [];
    cargandoHospedajes = false;

    readonly objHabitacion = signal<HabitacionCreateInput>({
        id_hospedaje: '',
        numero: '',
        tipo: '',
        descripcion: '',
        capacidad: 1,
        precio_noche: 0,
        estado: 'disponible'
    });

    readonly frmHabitacion = form(this.objHabitacion, (s) => {

        required(s.id_hospedaje, {
            message: 'Debes seleccionar un hospedaje.'
        });

        validate(s.id_hospedaje, (context) =>
            Number(context.value()) > 0
                ? null
                : { kind: 'invalid', message: 'Selecciona un hospedaje válido.' }
        );

        required(s.numero, {
            message: 'El número de habitación es obligatorio.'
        });

        maxLength(s.numero, 30, {
            message: 'El número no puede superar los 30 caracteres.'
        });

        required(s.tipo, {
            message: 'El tipo de habitación es obligatorio.'
        });

        maxLength(s.tipo, 50, {
            message: 'El tipo no puede superar los 50 caracteres.'
        });

        maxLength(s.descripcion, 500, {
            message: 'La descripción no puede superar los 500 caracteres.'
        });

        required(s.capacidad, {
            message: 'La capacidad es obligatoria.'
        });

        validate(s.capacidad, (context) =>
            Number.isInteger(context.value()) && context.value() > 0
                ? null
                : { kind: 'invalid', message: 'La capacidad debe ser un número entero mayor que cero.' }
        );

        required(s.precio_noche, {
            message: 'El precio por noche es obligatorio.'
        });

        validate(s.precio_noche, (context) =>
            Number.isFinite(context.value()) && context.value() >= 0
                ? null
                : { kind: 'invalid', message: 'El precio debe ser igual o mayor que cero.' }
        );

        required(s.estado, {
            message: 'Debes seleccionar un estado.'
        });

        validate(s.estado, (context) =>
            ['disponible', 'mantenimiento'].includes(context.value())
                ? null
                : { kind: 'invalid', message: 'Selecciona un estado válido.' }
        );

    }, {
        submission: {
            action: async () => {
                this.dialogRef.close({
                    ...this.objHabitacion(),
                    id_hospedaje: Number(this.objHabitacion().id_hospedaje)
                });
            }
        }
    });

    ngOnInit(): void {

        if (this.isEditing) {
            this.titulo = 'Editar habitación';

            this.objHabitacion.set({
                id_habitacion: this.data.data.id_habitacion,
                id_hospedaje: String(this.data.data.id_hospedaje),
                numero: this.data.data.numero ?? '',
                tipo: this.data.data.tipo ?? '',
                descripcion: this.data.data.descripcion ?? '',
                capacidad: Number(this.data.data.capacidad),
                precio_noche: Number(this.data.data.precio_noche),
                estado: this.data.data.estado?.toLowerCase() ?? 'disponible'
            });
        }

        this.cargarHospedajes();
    }

    cargarHospedajes(): void {
        this.cargandoHospedajes = true;

        this.hospedajesService.obtenerHospedajes(0, 100).subscribe({
            next: (respuesta) => {
                this.hospedajes = (respuesta.data ?? respuesta)
                    .filter((hospedaje: any) => hospedaje.estado === 'activo');

                this.cargandoHospedajes = false;
            },
            error: (error) => {
                console.error('Error al cargar hospedajes:', error);
                this.cargandoHospedajes = false;
            }
        });
    }
}
