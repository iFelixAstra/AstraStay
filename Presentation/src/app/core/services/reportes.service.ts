import { Injectable } from '@angular/core';
import { HttpClient, HttpParams } from '@angular/common/http';
import { Observable } from 'rxjs';
import { API_BASE_URL } from '../config/api-url';

@Injectable({
    providedIn: 'root'
})
export class ReportesService {

    private apiUrl = `${API_BASE_URL}/reportes`;

    constructor(private http: HttpClient) {}

    obtenerIngresos(
        fechaInicio?: string,
        fechaFin?: string
    ): Observable<any> {
        return this.http.get<any>(
            `${this.apiUrl}/ingresos`,
            {
                params: this.crearParametros(fechaInicio, fechaFin)
            }
        );
    }

    obtenerReservasHospedaje(
        fechaInicio?: string,
        fechaFin?: string
    ): Observable<any> {
        return this.http.get<any>(
            `${this.apiUrl}/reservas-hospedaje`,
            {
                params: this.crearParametros(fechaInicio, fechaFin)
            }
        );
    }

    obtenerRendimientoTours(
        fechaInicio?: string,
        fechaFin?: string
    ): Observable<any> {
        return this.http.get<any>(
            `${this.apiUrl}/rendimiento-tours`,
            {
                params: this.crearParametros(fechaInicio, fechaFin)
            }
        );
    }

    obtenerActividadUsuarios(
        fechaInicio?: string,
        fechaFin?: string
    ): Observable<any> {
        return this.http.get<any>(
            `${this.apiUrl}/actividad-usuarios`,
            {
                params: this.crearParametros(fechaInicio, fechaFin)
            }
        );
    }

    private crearParametros(
        fechaInicio?: string,
        fechaFin?: string
    ): HttpParams {
        let params = new HttpParams();

        if (fechaInicio) {
            params = params.set('fecha_inicio', fechaInicio);
        }

        if (fechaFin) {
            params = params.set('fecha_fin', fechaFin);
        }

        return params;
    }
}