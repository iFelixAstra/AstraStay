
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
    minLength,
    maxLength,
    validate,
    SchemaPath,
    RootFieldContext
} from '@angular/forms/signals';

interface UsuarioCreateInput {
    id_usuario?: number;
    nombre: string;
    apellidos: string;
    correo: string;
    telefono: string;
    password: string;
    rol: 'cliente' | 'administrador';
    estado: 'activo' | 'inactivo';
}

// Validar formatos de texto
function matchPattern(
    field: SchemaPath<string>,
    pattern: RegExp,
    message: string,
    optional = false
) {
    return validate(
        field,
        (context: RootFieldContext<string>): {
            kind: string;
            message: string;
        } | null => {
            const value = context.value();

            return (optional && !value) || pattern.test(value)
                ? null
                : { kind: 'pattern', message };
        }
    );
}

@Component({
    selector: 'app-usuarios-form',
    imports: [
        MatDialogModule,
        MatButtonModule,
        MatFormFieldModule,
        MatInputModule,
        MatDividerModule,
        FormRoot,
        FormField
    ],
    templateUrl: './usuarios-form.html',
    styleUrl: './usuarios-form.css'
})
export class UsuariosForm implements OnInit {

    dialogRef = inject(MatDialogRef<UsuariosForm>);
    readonly data = inject<any>(MAT_DIALOG_DATA);

    titulo = 'Registrar usuario';

    readonly isEditing = this.data?.data !== undefined;

    objUsuario = signal<UsuarioCreateInput>({
        nombre: '',
        apellidos: '',
        correo: '',
        telefono: '',
        password: '',
        rol: 'cliente',
        estado: 'activo'
    });

    frmUsuario = form(
        this.objUsuario,
        (s) => {

            // NOMBRE
            required(s.nombre, {
                message: 'El nombre es requerido'
            });

            maxLength(s.nombre, 100, {
                message: 'El nombre no puede superar los 100 caracteres'
            });

            // APELLIDOS
            required(s.apellidos, {
                message: 'Los apellidos son requeridos'
            });

            maxLength(s.apellidos, 150, {
                message: 'Los apellidos no pueden superar los 150 caracteres'
            });

            // CORREO
            required(s.correo, {
                message: 'El correo electrónico es requerido'
            });

            matchPattern(
                s.correo,
                /^[^\s@]+@[^\s@]+\.[^\s@]+$/,
                'Ingrese un correo electrónico válido'
            );

            maxLength(s.correo, 120, {
                message: 'El correo no puede superar los 120 caracteres'
            });

            // TELÉFONO (OPCIONAL)
            maxLength(s.telefono, 20, {
                message: 'El teléfono no puede superar los 20 caracteres'
            });

            matchPattern(
                s.telefono,
                /^[0-9+\-\s()]{8,20}$/,
                'Ingrese un teléfono válido',
                true
            );

            // CONTRASEÑA
            if (!this.isEditing) {
                required(s.password, {
                    message: 'La contraseña es requerida'
                });
            }

            validate(
                s.password,
                (context: RootFieldContext<string>) => {
                    const value = context.value();

                    return (this.isEditing && !value) || value.length >= 8
                        ? null
                        : {
                            kind: 'invalid',
                            message: 'La contraseña debe tener al menos 8 caracteres'
                        };
                }
            );

            maxLength(s.password, 255, {
                message: 'La contraseña no puede superar los 255 caracteres'
            });

            // ROL
            validate(
                s.rol,
                (context: RootFieldContext<string>) => {
                    return ['cliente', 'administrador'].includes(context.value())
                        ? null
                        : {
                            kind: 'invalid',
                            message: 'Seleccione un rol válido'
                        };
                }
            );

            // ESTADO
            validate(
                s.estado,
                (context: RootFieldContext<string>) => {
                    return ['activo', 'inactivo'].includes(context.value())
                        ? null
                        : {
                            kind: 'invalid',
                            message: 'Seleccione un estado válido'
                        };
                }
            );
        },
        {
            submission: {
                action: async () => {

                    const datos = { ...this.objUsuario() };

                    // No enviar rol ni estado al registrar.
                    // El backend asigna cliente y activo automáticamente.
                    if (!this.isEditing) {
                        delete (datos as Partial<UsuarioCreateInput>).rol;
                        delete (datos as Partial<UsuarioCreateInput>).estado;
                    }

                    // No enviar la contraseña si se dejó vacía al editar.
                    if (this.isEditing && !datos.password) {
                        delete (datos as Partial<UsuarioCreateInput>).password;
                    }

                    // El ID se utiliza para identificar el usuario,
                    // no forma parte de los datos de actualización.
                    delete (datos as Partial<UsuarioCreateInput>).id_usuario;

                    this.dialogRef.close(datos);
                }
            }
        }
    );

    ngOnInit(): void {

        if (this.isEditing) {
            this.titulo = 'Editar usuario';

            this.objUsuario.set({
                id_usuario: this.data.data.id_usuario,
                nombre: this.data.data.nombre ?? '',
                apellidos: this.data.data.apellidos ?? '',
                correo: this.data.data.correo ?? '',
                telefono: this.data.data.telefono ?? '',
                password: '',
                rol: this.data.data.rol ?? 'cliente',
                estado: this.data.data.estado?.toLowerCase() ?? 'activo'
            });
        }
    }
}
