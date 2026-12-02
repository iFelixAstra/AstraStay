
import { Component, inject, OnInit, signal } from '@angular/core';

import {
    MatDialogModule,
    MatDialogRef,
    MAT_DIALOG_DATA
} from '@angular/material/dialog';

import { MatButtonModule } from '@angular/material/button';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { MatDividerModule } from '@angular/material/divider';

import {
    FormRoot,
    FormField,
    form,
    required,
    maxLength,
    validate,
    SchemaPath,
    RootFieldContext
} from '@angular/forms/signals';

interface HospedajeCreateInput {
    id_hospedaje?: number;
    nombre: string;
    descripcion: string;
    tipo: string;
    direccion: string;
    provincia: string;
    canton: string;
    capacidad_maxima: number;
    telefono: string;
    correo: string;
    precio_referencia: number | null;
    estado: string;
}

function matchPattern(
    field: SchemaPath<string>,
    pattern: RegExp,
    message: string,
    optional = false
) {
    return validate(
        field,
        (context: RootFieldContext<string>) => {
            const value = context.value();

            return (optional && !value) || pattern.test(value)
                ? null
                : { kind: 'pattern', message };
        }
    );
}

@Component({
    selector: 'app-hospedajes-form',
    imports: [
        MatDialogModule,
        MatButtonModule,
        MatFormFieldModule,
        MatInputModule,
        MatDividerModule,
        FormRoot,
        FormField
    ],
    templateUrl: './hospedajes-form.html',
    styleUrl: './hospedajes-form.css'
})
export class HospedajesForm implements OnInit {

    dialogRef = inject(MatDialogRef<HospedajesForm>);
    readonly data = inject<any>(MAT_DIALOG_DATA);

    titulo = 'Registrar hospedaje';

    readonly isEditing = this.data?.data !== undefined;

    objHospedaje = signal<HospedajeCreateInput>({
        nombre: '',
        descripcion: '',
        tipo: '',
        direccion: '',
        provincia: '',
        canton: '',
        capacidad_maxima: 1,
        telefono: '',
        correo: '',
        precio_referencia: null,
        estado: 'activo'
    });

    frmHospedaje = form(
        this.objHospedaje,
        (s) => {


            required(s.nombre, {
                message: 'El nombre es obligatorio.'
            });

            maxLength(s.nombre, 150, {
                message: 'El nombre no puede superar los 150 caracteres.'
            });

            required(s.tipo, {
                message: 'El tipo de hospedaje es obligatorio.'
            });

            maxLength(s.tipo, 50, {
                message: 'El tipo no puede superar los 50 caracteres.'
            });

            required(s.direccion, {
                message: 'La dirección es obligatoria.'
            });

            maxLength(s.direccion, 255, {
                message: 'La dirección no puede superar los 255 caracteres.'
            });

            required(s.provincia, {
                message: 'La provincia es obligatoria.'
            });

            maxLength(s.provincia, 80, {
                message: 'La provincia no puede superar los 80 caracteres.'
            });

            maxLength(s.canton, 80, {
                message: 'El cantón no puede superar los 80 caracteres.'
            });

            required(s.capacidad_maxima, {
                message: 'La capacidad máxima es obligatoria.'
            });

            validate(
                s.capacidad_maxima,
                (context: RootFieldContext<number>) => {
                    const value = context.value();

                    return Number.isInteger(value) && value > 0
                        ? null
                        : {
                            kind: 'invalid',
                            message: 'La capacidad debe ser un entero mayor que cero.'
                        };
                }
            );

            maxLength(s.telefono, 25, {
                message: 'El teléfono no puede superar los 25 caracteres.'
            });

            maxLength(s.correo, 150, {
                message: 'El correo no puede superar los 150 caracteres.'
            });

            matchPattern(
                s.correo,
                /^[^\s@]+@[^\s@]+\.[^\s@]+$/,
                'Ingrese un correo electrónico válido.',
                true
            );

            validate(
                s.precio_referencia,
                (context: RootFieldContext<number | null>) => {
                    const value = context.value();

                    if (value === null) {
                        return null;
                    }

                    return Number.isFinite(value)
                        && value >= 0
                        && value <= 99999999.99
                        ? null
                        : {
                            kind: 'invalid',
                            message: 'El precio debe estar entre 0 y 99 999 999.99.'
                        };
                }
            );

            required(s.estado, {
                message: 'El estado es obligatorio.'
            });
        },
        {
            submission: {
                action: async () => {
                    this.dialogRef.close(this.objHospedaje());
                }
            }
        }
    );

    ngOnInit(): void {

        if (this.isEditing) {
            this.titulo = 'Editar hospedaje';

            this.objHospedaje.set({
                id_hospedaje: this.data.data.id_hospedaje,
                nombre: this.data.data.nombre ?? '',
                descripcion: this.data.data.descripcion ?? '',
                tipo: this.data.data.tipo ?? '',
                direccion: this.data.data.direccion ?? '',
                provincia: this.data.data.provincia ?? '',
                canton: this.data.data.canton ?? '',
                capacidad_maxima: Number(this.data.data.capacidad_maxima),
                telefono: this.data.data.telefono ?? '',
                correo: this.data.data.correo ?? '',
                precio_referencia:
                    this.data.data.precio_referencia == null
                        ? null
                        : Number(this.data.data.precio_referencia),
                estado: this.data.data.estado?.toLowerCase() ?? 'activo'
            });
        }
    }
}
