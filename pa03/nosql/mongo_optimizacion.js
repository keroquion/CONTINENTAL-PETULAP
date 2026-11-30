// PA03 - Cómo se haría la misma optimización en MongoDB (mongosh).
// Este archivo es una guía: el proyecto real usa MariaDB.
// Para probarlo:  mongosh petulap_pa03 mongo_optimizacion.js

// 1) En MongoDB no hay JOIN de tres tablas: lo normal es guardar en el mismo
//    documento los datos del cliente y la marca que siempre se muestran juntos.
db.equipos.drop();
const marcas = ['HP', 'Lenovo', 'Dell', 'Asus', 'Acer', 'Toshiba', 'Apple', 'MSI'];
const estados = ['recibido', 'diagnostico', 'reparacion', 'listo', 'entregado'];
const docs = [];
for (let i = 1; i <= 10000; i++) {
    docs.push({
        serie: 'SN' + (100000 + i),
        modelo: marcas[i % marcas.length] + ' modelo ' + (i % 30),
        marca: marcas[i % marcas.length],
        cliente: { dni: String(40000000 + i % 3000), nombres: 'Cliente ' + (i % 3000) },
        falla: 'Falla de prueba',
        estado: estados[i % estados.length],
        costo: 60 + (i * 53) % 640,
        fecha_ingreso: new Date(2025, 0, 2 + (i * 131) % 690)
    });
}
db.equipos.insertMany(docs);

// 2) ANTES: sin índice, la búsqueda por serie revisa toda la colección.
//    En el resultado mirar: winningPlan.stage = "COLLSCAN",
//    executionStats.totalDocsExamined (≈ 10 000) y executionTimeMillis.
printjson(
    db.equipos.find({ serie: 'SN104890' }).explain('executionStats').executionStats
);

// 3) Índices equivalentes a los de MariaDB
db.equipos.createIndex({ serie: 1 });                       // = idx_equipos_serie
db.equipos.createIndex({ 'cliente.dni': 1 });               // = uq_clientes_dni
db.equipos.createIndex({ estado: 1, fecha_ingreso: -1 });   // = idx_equipos_estado_fecha
db.equipos.createIndex({ fecha_ingreso: 1 });               // = idx_equipos_fecha

// 4) DESPUÉS: la misma búsqueda pasa a IXSCAN y examina 1 documento.
//    La proyección cumple el papel de no usar SELECT *.
printjson(
    db.equipos.find({ serie: 'SN104890' }, { _id: 0, serie: 1, modelo: 1, estado: 1, 'cliente.nombres': 1 })
        .explain('executionStats').executionStats
);

// 5) Bandeja del taller: usa el índice compuesto y no ordena en memoria
//    (en el plan no debe aparecer la etapa SORT).
printjson(
    db.equipos.find({ estado: 'reparacion' }).sort({ fecha_ingreso: -1 }).limit(20)
        .explain('executionStats').queryPlanner.winningPlan
);

// 6) Reporte del mes con rango de fechas (igual que en SQL, sin funciones
//    sobre el campo) y agrupado por marca.
db.equipos.aggregate([
    { $match: { fecha_ingreso: { $gte: new Date('2026-10-01'), $lt: new Date('2026-11-01') } } },
    { $group: { _id: '$marca', equipos: { $sum: 1 }, total: { $sum: '$costo' } } },
    { $sort: { equipos: -1 } }
]);
