import { Component, OnInit, ChangeDetectorRef, inject } from '@angular/core';
import { CommonModule } from '@angular/common';
import { Observable } from 'rxjs';
import { ReportesService } from '../../core/services/reportes.service';

type TipoReporte = 'ingresos' | 'reservas' | 'tours' | 'usuarios';

@Component({
    selector: 'app-reportes',
    imports: [CommonModule],
    templateUrl: './reportes.html',
    styleUrl: './reportes.css'
})
export class Reportes implements OnInit {

    private readonly cdr = inject(ChangeDetectorRef);

    constructor(private reportesService: ReportesService) { }

    reporteActivo: TipoReporte = 'ingresos';

    fechaInicio = '';
    fechaFin = '';

    datosReporte: any = null;

    cargando = false;
    error = '';

    ngOnInit(): void {
        const hoy = new Date();

        this.fechaFin = this.formatearFecha(hoy);

        const primerDia = new Date(
            hoy.getFullYear(),
            hoy.getMonth(),
            1
        );

        this.fechaInicio = this.formatearFecha(primerDia);

        this.cargarReporte();
    }

    get datos(): any {
        return this.datosReporte?.data ?? this.datosReporte;
    }

    get ingresosMensuales(): any[] {
        return this.datos?.ingresos_mensuales ?? [];
    }

    get ingresoMaximo(): number {
        return Math.max(
            1,
            ...this.ingresosMensuales.map((item: any) => Number(item.total) || 0)
        );
    }

    get reservasPorEstado(): any[] {
        return this.datos?.reservas_por_estado ?? [];
    }

    get hospedajesPopulares(): any[] {
        return this.datos?.hospedajes_mas_reservados ?? [];
    }

    get reservaMaxima(): number {
        return Math.max(
            1,
            ...this.hospedajesPopulares.map((item: any) => Number(item.total_reservas) || 0)
        );
    }

    get toursPopulares(): any[] {
        return this.datos?.tours_populares ?? [];
    }

    get salidasPopulares(): any[] {
        return this.datos?.salidas_mayor_demanda ?? [];
    }

    get participantesMaximos(): number {
        return Math.max(
            1,
            ...this.toursPopulares.map((item: any) => Number(item.total_participantes) || 0)
        );
    }

    get usuariosPorRol(): any[] {
        return this.datos?.usuarios_por_rol ?? [];
    }

    get usuariosPorEstado(): any[] {
        return this.datos?.usuarios_por_estado ?? [];
    }

    get registrosMensuales(): any[] {
        return this.datos?.registros_mensuales ?? [];
    }

    get registrosMaximos(): number {
        return Math.max(
            1,
            ...this.registrosMensuales.map((item: any) => Number(item.cantidad) || 0)
        );
    }

    private formatearFecha(fecha: Date): string {
        const anio = fecha.getFullYear();
        const mes = String(fecha.getMonth() + 1).padStart(2, '0');
        const dia = String(fecha.getDate()).padStart(2, '0');

        return `${anio}-${mes}-${dia}`;
    }

    seleccionarReporte(reporte: TipoReporte): void {
        if (this.reporteActivo === reporte) {
            return;
        }

        this.reporteActivo = reporte;
        this.cargarReporte();
    }

    actualizarFechaInicio(event: Event): void {
        this.fechaInicio = (event.target as HTMLInputElement).value;
    }

    actualizarFechaFin(event: Event): void {
        this.fechaFin = (event.target as HTMLInputElement).value;
    }

    porcentaje(valor: number, maximo: number): number {
        if (!maximo || maximo <= 0) {
            return 0;
        }

        return Math.min(100, Math.max(0, (Number(valor) / maximo) * 100));
    }

    nombreMes(periodo: string): string {
        if (!periodo) return '';

        const [anio, mes] = periodo.split('-').map(Number);

        const fecha = new Date(anio, mes - 1, 1);

        return new Intl.DateTimeFormat('es-CR', {
            month: 'short',
            year: '2-digit'
        }).format(fecha);
    }

    nombreEstado(estado: string): string {
        const estados: Record<string, string> = {
            pendiente: 'Pendiente',
            confirmada: 'Confirmada',
            confirmado: 'Confirmado',
            completada: 'Completada',
            completado: 'Completado',
            cancelada: 'Cancelada',
            cancelado: 'Cancelado',
            activo: 'Activo',
            inactivo: 'Inactivo'
        };

        return estados[estado?.toLowerCase()] ?? estado;
    }

    cargarReporte(): void {

        if (
            !this.fechaInicio ||
            !this.fechaFin ||
            this.fechaInicio > this.fechaFin
        ) {
            this.error = 'Seleccione un rango de fechas válido.';
            this.datosReporte = null;
            this.cdr.markForCheck();
            return;
        }

        this.cargando = true;
        this.error = '';
        this.datosReporte = null;

        this.cdr.markForCheck();

        let consulta: Observable<any> | null = null;

        switch (this.reporteActivo) {

            case 'ingresos':
                consulta = this.reportesService.obtenerIngresos(
                    this.fechaInicio,
                    this.fechaFin
                );
                break;

            case 'reservas':
                consulta = this.reportesService.obtenerReservasHospedaje(
                    this.fechaInicio,
                    this.fechaFin
                );
                break;

            case 'tours':
                consulta = this.reportesService.obtenerRendimientoTours(
                    this.fechaInicio,
                    this.fechaFin
                );
                break;

            case 'usuarios':
                consulta = this.reportesService.obtenerActividadUsuarios(
                    this.fechaInicio,
                    this.fechaFin
                );
                break;
        }

        if (!consulta) {
            this.cargando = false;
            this.cdr.markForCheck();
            return;
        }

        consulta.subscribe({
            next: (respuesta) => {
                this.datosReporte = respuesta?.data ?? respuesta;
                this.cargando = false;

                console.log(
                    `Reporte ${this.reporteActivo}:`,
                    this.datosReporte
                );

                this.cdr.markForCheck();
            },
            error: (error) => {
                console.error('Error al consultar reporte:', error);

                this.error =
                    error.error?.error ??
                    'No se pudo obtener la información del reporte.';

                this.cargando = false;
                this.cdr.markForCheck();
            }
        });
    }
}
