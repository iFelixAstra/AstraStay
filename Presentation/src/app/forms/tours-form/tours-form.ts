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

interface TourCreateInput {
    id_tour?: number;
    id_hospedaje: string;
    nombre: string;
    descripcion: string;
    ubicacion: string;
    duracion_minutos: number;
    precio_persona: number;
    edad_minima: number;
    estado: string;
}

@Component({
    selector: 'app-tours-form',
    imports: [
        MatDialogModule,
        MatButtonModule,
        MatFormFieldModule,
        MatInputModule,
        FormRoot,
        FormField
    ],
    templateUrl: './tours-form.html',
    styleUrl: './tours-form.css'
})
export class ToursForm implements OnInit {

    dialogRef = inject(MatDialogRef<ToursForm>);
    readonly data = inject<any>(MAT_DIALOG_DATA);
    private readonly hospedajesService = inject(HospedajesService);

    titulo = 'Registrar tour';
    readonly isEditing = this.data?.data !== undefined;

    hospedajes: any[] = [];
    cargandoHospedajes = false;

    objTour = signal<TourCreateInput>({
        id_hospedaje: '0',
        nombre: '',
        descripcion: '',
        ubicacion: '',
        duracion_minutos: 60,
        precio_persona: 0,
        edad_minima: 0,
        estado: 'activo'
    });

    frmTour = form(this.objTour, (s) => {

        required(s.id_hospedaje, {
            message: 'Debes seleccionar un hospedaje.'
        });

        validate(s.id_hospedaje, (context) =>
            Number.isInteger(Number(context.value())) && Number(context.value()) > 0
                ? null
                : { kind: 'invalid', message: 'Debes seleccionar un hospedaje válido.' }
        );

        required(s.nombre, {
            message: 'El nombre del tour es obligatorio.'
        });

        maxLength(s.nombre, 120, {
            message: 'El nombre no puede superar los 120 caracteres.'
        });

        maxLength(s.descripcion, 1000, {
            message: 'La descripción no puede superar los 1000 caracteres.'
        });

        required(s.ubicacion, {
            message: 'La ubicación es obligatoria.'
        });

        maxLength(s.ubicacion, 150, {
            message: 'La ubicación no puede superar los 150 caracteres.'
        });

        required(s.duracion_minutos, {
            message: 'La duración es obligatoria.'
        });

        validate(s.duracion_minutos, (context) =>
            Number.isInteger(context.value()) && context.value() > 0
                ? null
                : { kind: 'invalid', message: 'La duración debe ser un número entero mayor que cero.' }
        );

        required(s.precio_persona, {
            message: 'El precio por persona es obligatorio.'
        });

        validate(s.precio_persona, (context) =>
            Number.isFinite(context.value()) && context.value() >= 0
                ? null
                : { kind: 'invalid', message: 'El precio debe ser igual o mayor que cero.' }
        );

        required(s.edad_minima, {
            message: 'La edad mínima es obligatoria.'
        });

        validate(s.edad_minima, (context) =>
            Number.isInteger(context.value()) && context.value() >= 0
                ? null
                : { kind: 'invalid', message: 'La edad mínima debe ser un número entero igual o mayor que cero.' }
        );

        required(s.estado, {
            message: 'Debes seleccionar un estado.'
        });

    }, {
        submission: {
    action: async () => {
        const tour = {
            ...this.objTour(),
            id_hospedaje: Number(this.objTour().id_hospedaje),
            duracion_minutos: Number(this.objTour().duracion_minutos),
            precio_persona: Number(this.objTour().precio_persona),
            edad_minima: Number(this.objTour().edad_minima)
        };

        if (
            this.isEditing &&
            tour.id_hospedaje === Number(this.data.data.id_hospedaje)
        ) {
            const { id_hospedaje, ...datosTour } = tour;
            this.dialogRef.close(datosTour);
            return;
        }

        this.dialogRef.close(tour);
    }
}
    });

    ngOnInit(): void {
        this.cargarHospedajes();

        if (this.isEditing) {
            this.titulo = 'Editar tour';

            this.objTour.set({
                id_tour: this.data.data.id_tour,
                id_hospedaje: String(this.data.data.id_hospedaje),
                nombre: this.data.data.nombre ?? '',
                descripcion: this.data.data.descripcion ?? '',
                ubicacion: this.data.data.ubicacion ?? '',
                duracion_minutos: Number(this.data.data.duracion_minutos),
                precio_persona: Number(this.data.data.precio_persona),
                edad_minima: Number(this.data.data.edad_minima ?? 0),
                estado: this.data.data.estado?.toLowerCase() ?? 'activo'
            });
        }
    }

    cargarHospedajes(): void {
        this.cargandoHospedajes = true;

        this.hospedajesService.obtenerHospedajes(0, 100).subscribe({
            next: respuesta => {
                this.hospedajes = (respuesta.data ?? [])
                    .filter((hospedaje: any) => hospedaje.estado === 'activo');

                // Si el tour editado pertenece a un hospedaje inactivo,
                // lo mostramos para conservar su selección actual.
                if (this.isEditing) {
                    const idActual = Number(this.data.data.id_hospedaje);

                    const existe = this.hospedajes.some(
                        hospedaje => Number(hospedaje.id_hospedaje) === idActual
                    );

                    if (!existe) {
                        this.hospedajes.push({
                            id_hospedaje: idActual,
                            nombre: this.data.data.hospedaje ?? `Hospedaje #${idActual}`,
                            estado: 'inactivo'
                        });
                    }
                }

                this.cargandoHospedajes = false;
            },
            error: error => {
                console.error('Error al cargar hospedajes:', error);
                this.cargandoHospedajes = false;
                alert('No fue posible cargar los hospedajes.');
            }
        });
    }
}
