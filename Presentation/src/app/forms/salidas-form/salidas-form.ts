import { Component, inject, OnInit, signal, ChangeDetectorRef } from '@angular/core';
import { MAT_DIALOG_DATA, MatDialogModule, MatDialogRef } from '@angular/material/dialog';
import { MatButtonModule } from '@angular/material/button';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { FormRoot, FormField, form, required, validate } from '@angular/forms/signals';
import { ToursService } from '../../core/services/tours.service';

interface SalidaCreateInput {
    id_tour: string;
    fecha_hora_inicio: string;
    fecha_hora_fin: string;
    cupo_total: number;
}

@Component({
    selector: 'app-salidas-form',
    imports: [
        MatDialogModule,
        MatButtonModule,
        MatFormFieldModule,
        MatInputModule,
        FormRoot,
        FormField
    ],
    templateUrl: './salidas-form.html',
    styleUrl: './salidas-form.css'
})
export class SalidasForm implements OnInit {

    dialogRef = inject(MatDialogRef<SalidasForm>);
    readonly data = inject<any>(MAT_DIALOG_DATA);

    private toursService = inject(ToursService);
    private cdr = inject(ChangeDetectorRef);

    titulo = 'Registrar salida';
    readonly isEditing = this.data?.data !== undefined;

    tours: any[] = [];

    objSalida = signal<SalidaCreateInput>({
        id_tour: '',
        fecha_hora_inicio: '',
        fecha_hora_fin: '',
        cupo_total: 1
    });

    frmSalida = form(this.objSalida, (s) => {

        required(s.id_tour, {
            message: 'Debes seleccionar un tour.'
        });

        validate(s.id_tour, ctx =>
            Number(ctx.value()) > 0
                ? null
                : { kind: 'invalid', message: 'Selecciona un tour válido.' }
        );

        required(s.fecha_hora_inicio, {
            message: 'La fecha de inicio es obligatoria.'
        });

        required(s.fecha_hora_fin, {
            message: 'La fecha de finalización es obligatoria.'
        });

        validate(s.fecha_hora_fin, ctx => {
            const inicio = this.objSalida().fecha_hora_inicio;
            const fin = ctx.value();

            if (!inicio || !fin) return null;

            return new Date(fin).getTime() > new Date(inicio).getTime()
                ? null
                : {
                    kind: 'invalid',
                    message: 'La finalización debe ser posterior al inicio.'
                };
        });

        required(s.cupo_total, {
            message: 'El cupo total es obligatorio.'
        });

        validate(s.cupo_total, ctx =>
            Number.isInteger(ctx.value()) && ctx.value() > 0
                ? null
                : {
                    kind: 'invalid',
                    message: 'El cupo debe ser un número entero mayor que cero.'
                }
        );

    }, {
        submission: {
            action: async () => {
                const salida = this.objSalida();

                this.dialogRef.close({
                    id_tour: Number(salida.id_tour),
                    fecha_hora_inicio: this.formatearFechaAPI(salida.fecha_hora_inicio),
                    fecha_hora_fin: this.formatearFechaAPI(salida.fecha_hora_fin),
                    cupo_total: Number(salida.cupo_total)
                });
            }
        }
    });

    ngOnInit(): void {

        if (this.isEditing) {
            this.titulo = 'Editar salida';

            const salida = this.data.data;

            this.objSalida.set({
                id_tour: String(salida.id_tour),
                fecha_hora_inicio: this.formatearFechaFormulario(salida.fecha_hora_inicio),
                fecha_hora_fin: this.formatearFechaFormulario(salida.fecha_hora_fin),
                cupo_total: Number(salida.cupo_total)
            });
        }

        this.cargarTours();
    }

    cargarTours(): void {
        this.toursService.obtenerTours(0, 100).subscribe({
            next: respuesta => {
                const resultado = respuesta.data ?? [];

                this.tours = resultado.filter(
                    (tour: any) =>
                        tour.estado?.toLowerCase() === 'activo' ||
                        (this.isEditing &&
                            Number(tour.id_tour) === Number(this.data.data.id_tour))
                );

                this.cdr.markForCheck();
            },
            error: error => {
                console.error('Error al cargar los tours:', error);
                this.cdr.markForCheck();
            }
        });
    }

    formatearFechaFormulario(fecha: string): string {
        if (!fecha) return '';

        return fecha.replace(' ', 'T').slice(0, 16);
    }

    formatearFechaAPI(fecha: string): string {
        if (!fecha) return '';

        return fecha.slice(0, 16).replace('T', ' ') + ':00';
    }
}
