import { Component, signal } from '@angular/core';
import { form, FormField, FormRoot, required, email, minLength } from '@angular/forms/signals';
import { MatDialogRef } from '@angular/material/dialog';
import { MatDialogModule } from '@angular/material/dialog';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { MatButtonModule } from '@angular/material/button';

@Component({
    selector: 'app-registro-form',
    imports: [
        FormField,
        FormRoot,
        MatDialogModule,
        MatFormFieldModule,
        MatInputModule,
        MatButtonModule
    ],
    templateUrl: './registro-form.html',
    styleUrl: './registro-form.css'
})
export class RegistroForm {

    mostrarPassword = false;
    mostrarConfirmacion = false;

    errorPassword = signal('');

    registroModel = signal({
        nombre: '',
        apellidos: '',
        correo: '',
        telefono: '',
        password: '',
        confirmarPassword: ''
    });

    frmRegistro = form(this.registroModel, (path) => {

        required(path.nombre, {
            message: 'El nombre es obligatorio.'
        });

        required(path.apellidos, {
            message: 'Los apellidos son obligatorios.'
        });

        required(path.correo, {
            message: 'El correo electrónico es obligatorio.'
        });

        email(path.correo, {
            message: 'Ingresa un correo electrónico válido.'
        });

        required(path.telefono, {
            message: 'El teléfono es obligatorio.'
        });

        required(path.password, {
            message: 'La contraseña es obligatoria.'
        });

        minLength(path.password, 8, {
            message: 'La contraseña debe tener al menos 8 caracteres.'
        });

        required(path.confirmarPassword, {
            message: 'Confirma tu contraseña.'
        });

    });

    constructor(
        public dialogRef: MatDialogRef<RegistroForm>
    ) { }

    registrar() {

        const datos = this.registroModel();

        if (datos.password !== datos.confirmarPassword) {
            this.errorPassword.set('Las contraseñas no coinciden.');
            return;
        }

        this.errorPassword.set('');

        this.dialogRef.close({
            nombre: datos.nombre,
            apellidos: datos.apellidos,
            correo: datos.correo,
            telefono: datos.telefono,
            password: datos.password
        });

    }

    cerrar() {
        this.dialogRef.close();
    }

}