import { Component, signal } from '@angular/core';
import { form, FormField, FormRoot, required, email } from '@angular/forms/signals';
import { MatDialogRef } from '@angular/material/dialog';
import { MatDialogModule } from '@angular/material/dialog';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { MatButtonModule } from '@angular/material/button';

@Component({
    selector: 'app-login-form',
    imports: [
        FormField,
        FormRoot,
        MatDialogModule,
        MatFormFieldModule,
        MatInputModule,
        MatButtonModule
    ],
    templateUrl: './login-form.html',
    styleUrl: './login-form.css'
})
export class LoginForm {

    mostrarPassword = false;

    loginModel = signal({
        correo: '',
        password: ''
    });

    frmLogin = form(this.loginModel, (path) => {
        required(path.correo, {
            message: 'El correo electrónico es obligatorio.'
        });

        email(path.correo, {
            message: 'Ingresa un correo electrónico válido.'
        });

        required(path.password, {
            message: 'La contraseña es obligatoria.'
        });
    });

    constructor(
        public dialogRef: MatDialogRef<LoginForm>
    ) { }

    iniciarSesion() {

        const datos = this.loginModel();

        this.dialogRef.close({
            correo: datos.correo,
            password: datos.password
        });

    }

    cerrar() {
        this.dialogRef.close();
    }

}