$(() => {
  // ================= Utilidades =================
  // const empresaId = Number(document.getElementById('app').dataset.empresaId) || 0;
  const server1Url = 'https://tu-servidor/api/index.php?tipo=firebird'; // Cambia esto a la URL correcta
  
  
  const apiProxy = (file) => `controles/api_gastos_proxy.php?path=${encodeURIComponent(file)}`;

  const empresaId = "08";
  const qs = new URLSearchParams(window.location.search);
  const NMEM = qs.get('nmem') || '';
  const MODUCX = $('.modcx').attr('id');
  const NOMBCX = $('.nomcx').attr('id');
  const hoyISO = () => new Date().toISOString().split('T')[0];
  const fechaCompletaISO = () => new Date().toISOString();
  const two = (n) => String(n).padStart(2, '0');
  const nowStamp = () => {
    const d = new Date();
    return `${d.getFullYear()}-${two(d.getMonth()+1)}-${two(d.getDate())} ${two(d.getHours())}:${two(d.getMinutes())}:${two(d.getSeconds())}`;
  };
  const nowForDatetimeLocal = () => {
    const d = new Date();
    return `${d.getFullYear()}-${two(d.getMonth()+1)}-${two(d.getDate())}T${two(d.getHours())}:${two(d.getMinutes())}:${two(d.getSeconds())}`;
  };

  // Select2 con texto libre (tags)
  const initSelect2 = ($el) => $el.select2({
    placeholder: 'Seleccione una Opción...',
    allowClear: true,
    width: '100%',
    tags: true,
    selectOnClose: true,
    createTag: (params) => {
      const term = (params.term || '').trim();
      if (term === '') return null;
      return { id: term, text: term, newTag: true };
    },
    insertTag: (data, tag) => { data.push(tag); }
  });

  // Helpers numéricos defensivos
  window.toNumber = window.toNumber || function (v) {
    if (v == null) return 0;
    if (typeof v === 'number') return v;
    return parseFloat(String(v).replace(/,/g, '')) || 0;
  };
  window.cleanNumber = window.cleanNumber || function (text) {
    return window.toNumber(text);
  };

  const cleanNumber = (text) => window.cleanNumber(text);
  const toNumber = (v) => window.toNumber(v);

  // Relleno de selects
  const fillSelect = (
    $el,
    arr,
    mapFn,
    { withEmpty = true, preserve = null, triggerChange = false } = {}
  ) => {
    if (!$el || !$el.length) return;
    const prev = preserve ?? $el.val();

    $el.empty();
    if (withEmpty) $el.append('<option></option>');
    (arr || []).forEach((it) => $el.append(mapFn(it)));

    // restaurar si existía
    if (prev != null && prev !== '') {
      const hasPrev = $el.find(`option[value="${String(prev).replace(/"/g,'\\"')}"]`).length > 0;
      if (hasPrev) $el.val(prev);
    }
    if (triggerChange) $el.trigger('change.select2');
  };

  // =============== Estado global ===============
  let productos = [];
  let folioSaeI = '';
  let folioSaeP = '';
  let tiempoinicial = '';

  // =============== Plantilla ÚNICA ===============
  const plantillaUnica = `
  <!-- 1) Tipo de Capex -->
  <div class="col-md-2">
    <label class="form-label">Tipo de Capex</label>
    <select id="tipoCapex" class="form-control"></select>
  </div>


  <!-- 3) Fecha de Aplicación -->
  <div class="col-md-2">
    <label class="form-label">Fecha de Aplicación</label>
    <input type="date" id="fechaApl" class="form-control" />
  </div>

  <!-- 20) (Cuarilla) -->
  <div class="col-md-2">
    <label class="form-label">Cuadrilla</label>
    <select id="idCuadri" class="form-control"></select>
  </div>
  
  <!-- 4) Zona -->
  <div class="col-md-2">
    <label class="form-label">Zona</label>
    <select id="tipoZona" class="form-control"></select>
  </div>

  <!-- 12) Folio Incidencia -->
  <div class="col-md-2 tinc">
    <label class="form-label">Folio Incidencia</label>
    <input id="tipoInciden" class="form-control" placeholder="Ejem. 0023">
  </div>

  <!-- 7) Peso TN -->
  <div class="col-md-2 psTd">
    <label class="form-label">Peso TN</label>
    <input type="text" name="toneladas" id="toneladas" class="form-control text-center" value="">
  </div>

  <!-- 10) Garantia -->
  <div class="col-md-2 gng">
      <label class="form-label">
        Garantia
      </label>
      <input type="checkbox" name="garantia" class="garantia-check" value="1">
  </div>
  
  <!-- 5) Supervisor -->
  <div class="col-md-2 supD">
    <label class="form-label">Supervisor</label>
    <select id="tipoSuper" class="form-control"></select>
  </div>

  <!-- 6) Tecnico -->
  <div class="col-md-2">
    <label class="form-label">Tecnico</label>
    <select id="tipoTec" class="form-control"></select>
  </div>



  <!-- 8) Proyecto -->
  <div class="col-md-2">
    <label class="form-label">Proyecto</label>
    <select id="tipoProyec" class="form-control"></select>
  </div>

  <!-- 9) Presupuesto -->
  <div class="col-md-2">
    <label class="form-label">Presupuesto</label>
    <select id="tipoPresu" class="form-control"></select>
  </div>



  <!-- 11) No Economico -->
  <div class="col-md-2 mcb">
    <label class="form-label">No Economico</label>
    <select id="tipoEconomi" class="form-control"></select>
  </div>



  <!-- 13) Area de Manto -->
  <div class="col-md-2">
    <label class="form-label">Area de Manto</label>
    <select id="tipoArea" class="form-control"></select>
  </div>

  <!-- 14) Departamento -->
  <div class="col-md-2">
    <label class="form-label">Departamento</label>
    <input type="text" id="tipoDepart" class="form-control" placeholder="Departamento">
  </div>

  <!-- 15) Vehículo -->
  <div class="col-md-2">
    <label class="form-label">Vehículo</label>
    <select id="tipoVehi" class="form-control"></select>
  </div>

 

  <!-- 18) Gerente -->
  <div class="col-md-2">
    <label class="form-label">Gerente</label>
    <select id="tipoGerente" class="form-control"></select>
  </div>

  <!-- 19) Vuelta -->
  <div class="col-md-2">
    <label class="form-label">Vuelta</label>
    <input type="text" id="tipoVuelta" class="form-control" placeholder="Ej. 1, 2, 3...">
  </div>

  <!-- 20) Enviar a (Proveedor) -->
  <div class="col-md-2">
    <label class="form-label">Enviar a (Proveedor)</label>
    <select id="enviarAProve" class="form-control"></select>
  </div>
  

`;

  // =============== Iniciales fijos ===============
  $('#fechaHoy').val(hoyISO());
  // Helpers para valores externos (inyectados desde el server o escondidos en el DOM)
// Reemplaza tu versión actual por esta

  const elaboroVal = () => {
    // Prioridad: input hidden #sessionNombre > variable global window.SESSION_NOMBRE > cadena vacía
    return ($('#sessionNombre').val() || window.SESSION_NOMBRE || '').toString().trim();
  };

  const MAX_CMT = 250;

  // Límite duro en inputs/textarea (recorta incluso si pegan)
  function enforceMaxLen($input, max) {
    if (!$input || !$input.length) return;
    const clamp = () => {
      const v = ($input.val() || '').toString();
      if (v.length > max) $input.val(v.slice(0, max));
    };
    $input.off('.enforceMaxLen')
          .on('input.enforceMaxLen paste.enforceMaxLen', () => setTimeout(clamp, 0));
    clamp();
  }
  enforceMaxLen($('#tipComen'), MAX_CMT);
  $('#tipComen').attr('maxlength', MAX_CMT);

  cargarProveedores(); // encabezado fijo (proveedor principal)

  // Tipo de Gasto (quedarse como select + texto libre, sin condicionar CAPEX)
  initSelect2($('#tipoGasto'));

  $.ajax({
    url: 'modelos_sae/get_datosSae.php',
    type: 'POST',
    data: { accion: 'tipoGasto', empresa: NMEM },
    success: function (resp) {
      const p = JSON.parse(resp);
      fillSelect(
        $('#tipoGasto'),
        p,
        (r) => `<option value="${r['descripcion']}" data-abgasto="${r['abrevig']}">${r['id']} - ${r['descripcion']}</option>`
      );
      $('#tipoGasto').val(null).trigger('change.select2');
    },
    error: (xhr, s, e) => console.error('Error tipoGasto:', s, e),
  });

  // Productos (para partidas)
// ===== VARIABLE GLOBAL =====

// Productos (para partidas)
initSelect2($('.producto'));
$('#tipoProdSA').empty().append('<option></option>');

$.ajax({
  url: apiProxy('get_gastosSae_api.php'),
  type: 'POST',
  dataType: 'json',
  data: { accion: 'tipoProdAl', empresa: NMEM },
  success: function (data) {
    productos = data || []; // <-- asigna globalmente

    const mapOpt = (p) =>
      `<option value="${p.CVE_ART}" data-uni="${p.UNI_MED}" data-esimpu="${p.CVE_ESQIMPU}" data-preciop="${p.ULT_COSTO}">
        ${p.CVE_ART} - ${p.DESCR}
      </option>`;

    fillSelect($('.producto'), productos, mapOpt);
    $('.producto').each(function () {
      const valActual = $(this).val() || '';
      fillSelect($(this), productos, mapOpt, true);
      if (valActual) $(this).val(valActual).trigger('change');
    });

    if (!$('#tabla-partidas tbody tr').length) crearFilaNueva();
  },
  error: function (xhr, status, error) {
    console.error('Error al cargar productos:', error);
  },
});



  // =============== SIEMPRE LA MISMA PLANTILLA ===============
  function pintarPlantillaUnica() {
    const proveedorActual = $('#tipoProve').val() || null;
    $('#contenidoDinamico').html(plantillaUnica);
    // Inicializar TODOS los selects del bloque como input libre
    $('#contenidoDinamico select').each(function () { initSelect2($(this)); });
    $('#fechaApl').val(hoyISO());

    // Cargas atómicas (independientes)
    cargarMonedas();
    cargarProveedores(proveedorActual);     // proveedor principal (header)
    cargarCapex();                          // << SIEMPRE todas las opciones, sin filtrar por tipo de gasto
    cargarTecnicosGlobal();
    cargarEconomicos();
    cargarZonas();
    cargarProyectosPresupuestosAreas();
    cargarResponsables();
    cargarVehiculos();
    cargarProveedoresEnviarA();             // segundo catálogo: Enviar a
    cargarSupervisores();
    cargarGerentes();
    cargarCuadrilla();
    // Folio SAE según tipo (respetamos tu mapeo existente por visibilidad)
    cargarFolioSaePorTipo($('#tipoGasto').val() || 'default');
  }

  // Pintamos una vez al cargar
  pintarPlantillaUnica();

  // Si cambian el tipo de gasto, no recondicionamos CAPEX; solo refrescamos folio
  $(document).on('change', '#tipoGasto', async function () {
    if (!tiempoinicial) tiempoinicial = nowStamp();
    cargarFolioSaePorTipo($('#tipoGasto').val() || 'default');
  });

  // =============== Cargas (AJAX) atómicas ===============
  // CAPEX: SIEMPRE TODAS LAS OPCIONES (ignora tipo de gasto)
  function cargarCapex() {
    $.ajax({
      url: 'modelos_sae/get_datosSae.php',
      type: 'POST',
      data: { accion: 'tipoCapex', empresa: NMEM }, // <-- sin tipoGas
      success: function (resp) {
        const p = JSON.parse(resp) || [];
        fillSelect($('#tipoCapex'), p, (r) =>
          `<option value="${r['descripcion']}" data-abcapex="${r['abrevia']}" data-idc="${r['id']}">${r['id']} - ${r['descripcion']}</option>`
        );
      },
    });
  }

function cargarMonedas() {
  const $el = $('#tipoMone');
  if ($el.length && !$el.data('select2')) initSelect2($el);

  $.ajax({
    url: apiProxy('get_gastosSae_api.php'),
    type: 'POST',
    dataType: 'json',
    data: { accion: 'tipoMone', empresa: NMEM },
    success: function (p = []) {
      fillSelect($('#tipoMone'), p, (r) =>
        `<option value="${r['NUM_MONED']}" data-cambio="${r['TCAMBIO']}">
          ${r['DESCR']}
        </option>`,
        { withEmpty: true }
      );

      setTimeout(() => {
        const $select = $('#tipoMone');
        const pesosOption = $select.find('option').filter(function() {
          return $(this).text().toLowerCase().includes('pesos');
        }).first();

        if (pesosOption.length > 0) {
          $select.val(pesosOption.val()).trigger('change.select2');
        } else {
          $select.val($select.find('option:eq(1)').val()).trigger('change.select2');
        }

        $select.off('change.moneda').on('change.moneda', function() {
          toggleTCambioInput($(this).val());
        });

        toggleTCambioInput($select.val());
      }, 100);
    },
  });
}


// Función para mostrar/ocultar el input de T. Cambio
function toggleTCambioInput(valorMoneda) {
  const $tcambioGroup = $('#tcambio-group'); // Ajusta este selector según tu HTML
  
  if (valorMoneda === '2') { // Dólares
    $tcambioGroup.show();
  } else { // Pesos u otras monedas
    $tcambioGroup.hide();
  }
}

function cargarProveedores(preseleccion = null) {
  const $el = $('#tipoProve');
  if (!$el.length) return;
  if (!$el.data('select2')) initSelect2($el);

  const valorPrevio = preseleccion ?? $el.val();

  $.ajax({
    url: apiProxy('get_gastosSae_api.php'),
    type: 'POST',
    dataType: 'json',
    data: { accion: 'tipoProve', empresa: NMEM },
    success: function (p = []) {
      const mapOpt = (r) =>
        `<option value="${r['CLAVE']}"
                 data-abprovee="${r['CLAVE']}"
                 data-nombreprovee="${r['NOMBRE']}">
          ${r['CLAVE']} - ${r['NOMBRE']}
        </option>`;
      fillSelect($el, p, mapOpt, { withEmpty: true, preserve: valorPrevio, triggerChange: true });
    },
    error: () => {
      if (valorPrevio) $el.val(valorPrevio).trigger('change.select2');
    }
  });
}

  function cargarCuadrilla(preseleccion = null) {
    const $el = $('#idCuadri');
    if (!$el.length) return;
    if (!$el.data('select2')) initSelect2($el);

    const valorPrevio = preseleccion ?? $el.val();

    $.ajax({
      url: 'modelos_sae/get_datosSae.php',
      type: 'POST',
      data: { accion: 'idCuadri', empresa: NMEM },
      success: function (resp) {
        const p = JSON.parse(resp) || [];
          const mapOpt = (r) => `<option value="${r['id_cuadrilla']}">${r['nombreCuadrilla']}</option>`;

        fillSelect($el, p, mapOpt, { withEmpty: true, preserve: valorPrevio, triggerChange: true });
      },
      error: () => {
        if (valorPrevio) $el.val(valorPrevio).trigger('change.select2');
      }
    });
  }

  // Segundo catálogo de proveedores: "Enviar a"
function cargarProveedoresEnviarA(preseleccion = null) {
  const $el = $('#enviarAProve');
  if (!$el.length) return;
  if (!$el.data('select2')) initSelect2($el);

  const valorPrevio = preseleccion ?? $el.val();

  $.ajax({
    url: apiProxy('get_gastosSae_api.php'),
    type: 'POST',
    dataType: 'json',
    data: { accion: 'tipoProve', empresa: NMEM },
    success: function (p = []) {
      const mapOpt = (r) =>
        `<option value="${r['CLAVE']}"
                 data-abprovee="${r['CLAVE']}"
                 data-nombreprovee="${r['NOMBRE']}">
          ${r['CLAVE']} - ${r['NOMBRE']}
        </option>`;
      fillSelect($el, p, mapOpt, { withEmpty: true, preserve: valorPrevio, triggerChange: true });
    },
    error: () => {
      if (valorPrevio) $el.val(valorPrevio).trigger('change.select2');
    }
  });
}


  function cargarProyectos() {
    const $el = $('#tipoProyec');
    if ($el.length && !$el.data('select2')) initSelect2($el);
    return new Promise((resolve) => {
      $.ajax({
        url: 'modelos_sae/get_datosSae.php',
        type: 'POST',
        data: { accion: 'tipoProyec', empresa: NMEM },
        success: function (resp) {
          const p = JSON.parse(resp) || [];
          fillSelect($('#tipoProyec'), p, (r) =>
            `<option value="${r['id_area']}" data-monto="${r['monto']}" data-nomproyecto="${r['nombre']}" data-idarea="${r['id_area']}">${r['nombre']}</option>`
          );
          resolve(p);
        },
        error: () => resolve([])
      });
    });
  }

  function cargarPresupuestosPorProyecto(idProy) {
    return new Promise((resolve) => {
      $.ajax({
        url: 'modelos_sae/get_datosSae.php',
        type: 'POST',
        data: { accion: 'presupProye', proycid: idProy, empresa: NMEM },
        success: function (resp) {
          const lista = JSON.parse(resp) || [];
          const enriched = lista.map(r => ({ ...r, _proy: idProy }));
          resolve(enriched);
        },
        error: () => resolve([])
      });
    });
  }

  function cargarAreasPorPresupuesto(idPresu) {
    return new Promise((resolve) => {
      $.ajax({
        url: 'modelos_sae/get_datosSae.php',
        type: 'POST',
        data: { accion: 'proyAre', idPresu, empresa: NMEM },
        success: function (resp) {
          const lista = JSON.parse(resp) || [];
          const enriched = lista.map(r => ({ ...r, _presu: idPresu }));
          resolve(enriched);
        },
        error: () => resolve([])
      });
    });
  }

async function cargarProyectosPresupuestosAreas() {
  // 1) Proyectos
  const proyectos = await cargarProyectos();

  // 2) Presupuestos (una sola llamada en vez de map)
  let presupuestosAll = [];
  if (Array.isArray(proyectos) && proyectos.length) {
    const presuRes = await cargarPresupuestosPorProyecto(proyectos.map(p => p.id_area));
    if (Array.isArray(presuRes)) {
      presupuestosAll = presuRes;
    }
  }

  if ($('#tipoPresu').length) {
    initSelect2($('#tipoPresu'));
    fillSelect($('#tipoPresu'), presupuestosAll, (r) =>
      `<option value="${r['nombre']}" data-id="${r['id']}" data-proy="${r['_proy'] || ''}">
        ${r['id']} - ${r['nombre']}
      </option>`
    );
  }

  // 3) Áreas (una sola llamada en vez de map)
  let areasAll = [];
  if (Array.isArray(presupuestosAll) && presupuestosAll.length) {
    const areasRes = await cargarAreasPorPresupuesto(presupuestosAll.map(p => p.id));
    if (Array.isArray(areasRes)) {
      areasAll = areasRes;
    }
  }

  if ($('#tipoArea').length) {
    initSelect2($('#tipoArea'));
    fillSelect($('#tipoArea'), areasAll, (r) =>
      `<option value="${r['id']}" data-nomare="${r['nombre']}" data-presu="${r['_presu'] || ''}">
        ${r['id']} - ${r['nombre']}
      </option>`
    );
  }
}


  function cargarSupervisores() {
    const $el = $('#tipoSuper');
    if (!$el.length) return;
    if (!$el.data('select2')) initSelect2($el);

    $.ajax({
      url: 'modelos_sae/get_datosSae.php',
      type: 'POST',
      data: { accion: 'tipoSuper', empresa: NMEM },
      success: function (resp) {
        const sups = JSON.parse(resp) || [];
        fillSelect(
          $el,
          sups,
          (s) => `
            <option value="${s.clave}" data-nombre="${s.nombre}" data-absuper="${s.clave}">
              ${s.clave} - ${s.nombre}
            </option>`
        );
      }
    });
  }

  function cargarGerentes() {
    const $el = $('#tipoGerente');
    if (!$el.length) return;
    if (!$el.data('select2')) initSelect2($el);

    $.ajax({
      url: 'modelos_sae/get_datosSae.php',
      type: 'POST',
      data: { accion: 'tipoGerente', empresa: NMEM },
      success: function (resp) {
        const gens = JSON.parse(resp) || [];
        fillSelect(
          $el,
          gens,
          (g) => `
            <option value="${g.clave}" data-nombre="${g.nombre}">
              ${g.clave} - ${g.nombre}
            </option>`
        );
      }
    });
  }



  function cargarEconomicos() {
    const $el = $('#tipoEconomi');
    if ($el.length && !$el.data('select2')) initSelect2($el);
    $.ajax({
      url: 'modelos_sae/get_datosSae.php',
      type: 'POST',
      data: { accion: 'tipoEconom', empresa: NMEM },
      success: function (resp) {
        const p = JSON.parse(resp) || [];
        fillSelect($('#tipoEconomi'), p, (r) =>
          `<option value="${r['id']}" data-ecoid="${r['cve_economico']}">${r['cve_economico']} - ${r['nombre']}</option>`
        );
      },
    });
  }

  function cargarResponsables() {
    const $el = $('#tipoRespons');
    if ($el.length && !$el.data('select2')) initSelect2($el);
    $.ajax({
      url: 'modelos_sae/get_datosSae.php',
      type: 'POST',
      data: { accion: 'tipoRespons', empresa: NMEM },
      success: function (resp) {
        const p = JSON.parse(resp) || [];
        fillSelect($('#tipoRespons'), p, (r) =>
          `<option value="${r['nombre']}" data-responsable="${r['nombre']}">${r['id']} - ${r['nombre']}</option>`
        );
      },
    });
  }

  function cargarVehiculos() {
    const $el = $('#tipoVehi');
    if ($el.length && !$el.data('select2')) initSelect2($el);
    $.ajax({
      url: 'modelos_sae/get_datosSae.php',
      type: 'POST',
      data: { accion: 'tipoVehi', empresa: NMEM },
      success: function (resp) {
        const p = JSON.parse(resp) || [];
        fillSelect($('#tipoVehi'), p, (r) => `<option value="${r['placas']}">${r['placas']}</option>`);
      },
    });
  }

  function cargarZonas() {
    const $el = $('#tipoZona');
    if (!$el.length) return;
    if (!$el.data('select2')) initSelect2($el);

    $.ajax({
      url: 'modelos_sae/get_datosSae.php',
      type: 'POST',
      data: { accion: 'tipoZona', empresa: NMEM },
      success: function (resp) {
        const zonas = JSON.parse(resp) || [];
        fillSelect(
          $el,
          zonas,
          (z) => `
            <option value="${z.territorio} ${z.ruta}" data-abzona="${z.territorio} ${z.ruta}">
              ${z.territorio} ${z.ruta}
            </option>`
        );

      }
    });
  }


  async function cargarFolioSaePorTipo(tipoGasto) {
    const tipMap = { 'Mantenimiento Correctivo':'MC', 'Gastos Indirectos':'GI', 'Mantenimiento Preventivo':'MP', 'Compras':'CO', 'default':'CO' };
    const tipo = tipMap[tipoGasto] || 'CO';
    return new Promise((resolve) => {
      $.ajax({
        url: apiProxy('get_gastosSae_api.php'),
        // url: 'modelos_sae/get_datosSae.php',
        type: 'POST',
        data: { accion: 'folioSae', tipo, empresa: NMEM },
        success: function (resp) {
          const p = resp; // ya es un objeto
          if (Array.isArray(p) && p.length) {
            for (var x in p) {
              let folio = parseInt(p[x]['ULT_DOC'], 10) || 0;
              folio += 1;
              folioSaeI = p[x]['SERIE'] + folio.toString().padStart(7, '0');
              $('#folioSae').val(folioSaeI);
              folioSaeP = p[x]['SERIE'];
            }
          }
          resolve(true);
        },
        error: () => resolve(false)
      });
    });
  }

  // =============== Comentario “prefijo” ===============
  function getGarantiaTexto() {
    const chk = document.querySelector('.garantia-check:checked');
    return chk ? (chk.value === '1' ? 'Garantía' : 'No Garantía') : '';
  }
  function limpiarPrefijoAnterior(texto, tecnicoActual) {
    let t = (texto || '').trim();
    const esc = (s) => s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    t = t.replace(/^\s*[^,]+,\s*(Garantía|No\s+Garantía)\s*,\s*/i, '');
    t = t.replace(/^\s*(Garantía|No\s+Garantía)\s*,\s*/i, '');
    if (tecnicoActual)
      t = t.replace(new RegExp(`^\\s*${esc(tecnicoActual)}\\s*,\\s*`, 'i'), '');
    return t;
  }
  function buildPrefijo({ abgasto, abcapex, tecnico, garantia }) {
    const partes = [];
    if (abgasto === 'MC' && abcapex === 'TK') { if (tecnico) partes.push(tecnico); if (garantia) partes.push(garantia); }
    else if (abgasto === 'MC' && (abcapex === 'SF' || abcapex === 'CF')) { if (garantia) partes.push(garantia); }
    else if (abgasto === 'MP' && abcapex === 'TK') { if (tecnico) partes.push(tecnico); }
    return partes.join(', ');
  }

  // ===================== Comentarios por fila =====================
  let filaActualComentario = $();
  let crearDespuesDeGuardar = false;
  let accionModal = null;

  function crearComentario(tr) {
    const $tr = tr ? $(tr) : $(this).closest('tr');
    filaActualComentario = $tr;

    const abgasto = $('#tipoGasto option:selected').data('abgasto');
    const abcapex = $('#tipoCapex option:selected').data('abgcapex') || $('#tipoCapex option:selected').data('abcapex');
    const tecnico = ($('#tipoTec option:selected').data('tecnico') || $('#tipoTec').val() || '').trim();
    const garantia = getGarantiaTexto();

    const comentarioPrevio = $tr.data('comentario') || '';
    const base = limpiarPrefijoAnterior(comentarioPrevio, tecnico);
    const prefijo = buildPrefijo({ abgasto, abcapex, tecnico, garantia });
    const texto = prefijo ? (base ? `${prefijo}, ${base}` : `${prefijo}, `) : base;



    // ====== NUEVO CAMPO DE COMENTARIO LIBRE POR PARTIDA ======
    const comentarioLibrePrevio = $tr.data('comentario_libre') || '';

    // Si no existe el textarea en el modal, lo creamos dinámicamente
    if (!$('#comentarioLibrePartida').length) {
      $('#modalComentario .modal-body').append(`
        <div class="form-group mt-2">
          <label for="comentarioLibrePartida">Comentario amplio</label>
          <textarea id="comentarioLibrePartida" class="form-control" rows="6" placeholder="Escribe aquí cualquier detalle adicional..."></textarea>
        </div>
      `);
    }

    $('#comentarioLibrePartida').val(comentarioLibrePrevio);

    $('#inputComentario').val(texto);
    // Limitar a 250 en el modal de comentario por partida
    $('#inputComentario').attr('maxlength', MAX_CMT);
    enforceMaxLen($('#inputComentario'), MAX_CMT);
    accionModal = null;
    $('#modalComentario').modal('show');
  }

  function guardarComentarioFila() {
    if (!filaActualComentario || !filaActualComentario.length) return;
    let val = ($('#inputComentario').val() || '').toString();
    if (val.length > MAX_CMT) val = val.slice(0, MAX_CMT); // doble seguro
    filaActualComentario.data('comentario', val);
    filaActualComentario.data('comentario_libre', $('#comentarioLibrePartida').val() || '');

  }


  $(document).on('click', '.comentario', function () {
    crearDespuesDeGuardar = false;
    accionModal = null;
    crearComentario(this.closest('tr'));
  });

  $(document).on('click', '#guardarComentario', function () {
    guardarComentarioFila();
    accionModal = 'guardar';
    $('#modalComentario').modal('hide');
  });

  $(document).on('click', '.cerrarmodal', function () {
    accionModal = 'cerrar';
    $('#modalComentario').modal('hide');
  });

  // >>> Cambiado: solo crear nueva fila si se GUARDÓ el comentario
  $(document).on('hidden.bs.modal', '#modalComentario', function () {
    let $destinoFoco =
      filaActualComentario && filaActualComentario.length
        ? filaActualComentario
        : $('#tabla-partidas tbody tr').last();

    if (crearDespuesDeGuardar && accionModal === 'guardar') {
      const $nueva = crearFilaNueva();
      if ($nueva && $nueva.length) $destinoFoco = $nueva;
    }

    $destinoFoco.find('.cantidad').trigger('focus');
    crearDespuesDeGuardar = false;
    accionModal = null;
  });

  $(document).on('keydown', '.subtotal', function (e) {
    if (e.key === 'Tab' && !e.shiftKey) {
      const $ultima = $('#tabla-partidas tbody tr').last();
      const $fila = $(this).closest('tr');
      if ($fila.is($ultima)) {
        e.preventDefault();
        crearDespuesDeGuardar = true;
        accionModal = null;
        crearComentario($fila);
      }
    }
  });

  function crearFilaNueva() {
    if (!Array.isArray(productos) || !productos.length) {
      console.warn('Catálogo de productos aún no cargado');
      return null;
    }
    const opciones = productos.map((p) => `
      <option value="${p.CVE_ART}" data-uni="${p.UNI_MED}" data-esimpu="${p.CVE_ESQIMPU}" data-preciop="${p.ULT_COSTO}">
        ${p.CVE_ART} - ${p.DESCR}
      </option>`).join('');

    const $row = $(`
    <tr>
      <td class="text-center"><button class="btn eliminar p-0" type="button"><img src="img/eliminar.png" alt="" style="width:70%;margin-top:5px;"></button></td>
      <td><input type="number" class="form-control consecutivo text-center" readonly></td>
      <td><input type="number" min="0" step="any" value="1" class="form-control cantidad text-center"></td>
      <td>
        <select class="form-control producto">
          <option value="" disabled selected></option>
          ${opciones}
        </select>
      </td>
      <td hidden><select class="form-control unidad" hidden></select></td>
      <td><input type="text" class="form-control text-center retisr" ></td>
      <td><input type="text" class="form-control text-center retiva" ></td>
      <td><input type="text" class="form-control text-center ivaiva" ></td>
      <td><input type="number" class="form-control costo"></td>
      <td><input type="text" class="form-control subtotal" readonly></td>
      <td class="text-center"><button class="btn comentario p-0" type="button"><img src="img/herramienta-lapiz.png" alt="" style="width:40%;margin-top:5px;"></button></td>
    </tr>`);

    $row.removeData('comentario').data('comentario', '');
    initSelect2($row.find('.producto'));
    $('#tabla-partidas tbody').append($row);
    actualizarConsecutivos();
    return $row;
  }

  function actualizarConsecutivos() {
    $('#tabla-partidas tbody tr').each(function (i) {
      $(this).find('.consecutivo').val(i + 1);
    });
  }

  $(document).on('click', '.eliminar', function () {
    const $tbody = $('#tabla-partidas tbody');
    if ($tbody.find('tr').length > 1) {
      $(this).closest('tr').remove();
      actualizarTotalesGenerales();
      actualizarConsecutivos();
    }
  });

  // Selección de producto en fila
  $(document).on('change', '.producto', function () {
    const $fila = $(this).closest('tr');
    const val = $(this).val();

    let $opt = $(this).find(':selected');
    let unidad = $opt.data('uni');
    let precio = toNumber($opt.data('preciop'));
    let esqImpu = $opt.data('esimpu');

    if (!unidad || !esqImpu || !precio) {
      const prod = productos.find((p) => p.CVE_ART === val);
      if (prod) {
        unidad = unidad || prod.UNI_MED;
        esqImpu = esqImpu || prod.CVE_ESQIMPU;
        precio = (precio || precio === 0) ? precio : toNumber(prod.ULT_COSTO);
      }
    }

    if (unidad) {
      $fila.find('.unidad').empty().append(`<option value="${unidad}">${unidad}</option>`);
    }
    if (Number.isFinite(precio)) {
      $fila.find('.costo').val(precio.toFixed(2));
    }

    const tipoCap = $('#tipoCapex').find(':selected').data('idc') || 1;
    calcularImpuestosPorFila($fila, esqImpu || 0, precio || 0, tipoCap);
    actualizarSubtotalFila($fila);
  });
  $(document).on('input', '.retisr,.retiva,.ivaiva', function() {
    $(this).data('manual', true);
  });
  // Impuestos por fila
function calcularImpuestosPorFila($fila, esqImpu, precioBase, tipoCap) {
  if (!esqImpu) {
    $fila.find('.retisr,.retiva,.ivaiva')
      .not('[data-manual="true"]') // ← No tocar si el usuario lo cambió
      .val(0)
      .prop('readonly', true);
    actualizarSubtotalFila($fila);
    actualizarTotalesGenerales();
    return;
  }

  if (tipoCap == 2 || tipoCap == 3) {
    $fila.find('.retisr,.retiva,.ivaiva').prop('readonly', false);

$.ajax({
  url: apiProxy('get_gastosSae_api.php'),
  type: 'POST',
  dataType: 'json',
  data: { accion: 'impuestosSa', esimpu: esqImpu, empresa: NMEM },
  success: function (impuestos = []) {
    if (impuestos.length) {
      const imp = impuestos[0];

      // Solo actualizar si el usuario NO los modificó manualmente
      if (!$fila.find('.retisr').data('manual'))
        $fila.find('.retisr').val(imp['IMPUESTO2'] || 0);

      if (!$fila.find('.retiva').data('manual'))
        $fila.find('.retiva').val(imp['IMPUESTO3'] || 0);

      if (!$fila.find('.ivaiva').data('manual'))
        $fila.find('.ivaiva').val(imp['IMPUESTO4'] || 0);
    } else {
      $fila.find('.retisr,.retiva,.ivaiva')
        .not('[data-manual="true"]')
        .val(0);
    }
    actualizarSubtotalFila($fila);
  },
});
    console.log('se actualiza los ivas');
  } else {
    // Si no es tipo 2 ni 3 → no recalcular si fueron modificados
    $fila.find('.retisr,.retiva,.ivaiva')
      .not('[data-manual="true"]')
      .val(0)
      .prop('readonly', true);
    actualizarSubtotalFila($fila);
    actualizarTotalesGenerales();
  }
}


  function actualizarSubtotalFila($fila) {
    const cantidad = toNumber($fila.find('.cantidad').val());
    const costo = toNumber($fila.find('.costo').val());
    const subtotal = cantidad * costo;
    $fila.find('.subtotal').val(
      subtotal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
    );
    actualizarTotalesGenerales();
  }

  function actualizarTotalesGenerales() {
    let base = 0, retISR = 0, retIVA = 0, IVA = 0;
    $('#tabla-partidas tbody tr').each(function () {
      const cantidad = toNumber($(this).find('.cantidad').val());
      const costo = toNumber($(this).find('.costo').val());
      const b = cantidad * costo;
      base += b;
      const pISR = toNumber($(this).find('.retisr').val());
      const pRIVA = toNumber($(this).find('.retiva').val());
      const pIVA = toNumber($(this).find('.ivaiva').val());
      retISR += b * (pISR / 100);
      retIVA += b * (pRIVA / 100);
      IVA += b * (pIVA / 100);
    });
    $('#subtotal').text(base.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
    $('#retISR').text(retISR.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
    $('#retIVA').text(retIVA.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
    $('#impuestos').text(IVA.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
    $('#total').text((base + retISR + retIVA + IVA).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
  }

  $(document).on('input', '.cantidad, .costo', function () {
    const $fila = $(this).closest('tr');
    const costo = toNumber($fila.find('.costo').val());
    const tipoCap = $('#tipoCapex').find(':selected').data('idc') || 1;
    let esqImpu = $fila.find('.producto option:selected').data('esimpu');
    if (!esqImpu) esqImpu = $('#tipoProdSA option:selected').data('esimpu') || 0;
    if (esqImpu) calcularImpuestosPorFila($fila, esqImpu, costo, tipoCap);
    else actualizarSubtotalFila($fila);
  });

  // =============== Comentario compacto tipComen ===============
  function construirValorComentario() {
    const abCapex = $('#tipoCapex option:selected').data('abcapex') || $('#tipoCapex').val() || '';
    const abGasto = $('#tipoGasto option:selected').data('abgasto') || $('#tipoGasto').val() || '';
    const abZona  = $('#tipoZona option:selected').data('abzona') || $('#tipoZona').val() || '';
    const abSuper = (
      $('#tipoSuper option:selected').data('absuper') || $('#tipoSuper').val() || ''
    ).toString().trim();

    const abTecni = (
      $('#tipoTec option:selected').data('abtecni') || $('#tipoTec').val() || ''
    ).toString().trim();



    const idProve = ($('#tipoProve option:selected').data('abprovee') || $('#tipoProve').val() || '').toString().trim();
    $('#tipComen').val(`${abCapex}-${abGasto}-${abZona}-${abSuper}-${abTecni}-${idProve}`.slice(0, MAX_CMT));

  }
  $(document).on('change', '#tipoCapex, #tipoGasto, #tipoZona, #tipoSuper, #tipoTec, #tipoProve', construirValorComentario);
  construirValorComentario();

  // =============== Guardar (solo obligatorio: CAPEX y alguna partida) ===============
  $('#guardar').off('click').on('click', function (e) {
    // e.preventDefault();
    Swal.fire({
      title: 'Comentarios del documento',
      html: `
        <div style="text-align:left;">
          <div class="form-group mb-3">
            <label for="comentarioAdic" style="font-weight:600;">Observaciones del documento</label>
            <textarea id="comentarioAdic" class="swal2-textarea m-0 w-100" placeholder="" rows="3"></textarea>
          </div>
          <div class="form-group mt-3">
            <label for="comentarioLibreDoc" style="font-weight:600;">Observaciones amplias</label>
            <textarea id="comentarioLibreDoc" class="swal2-textarea m-0 w-100" placeholder="Observacion amplias del documento..." rows="6"></textarea>
          </div>
        </div>
      `,
      showCancelButton: true,
      confirmButtonText: 'Adjuntar y continuar',
      cancelButtonText: 'Cancelar',
      allowOutsideClick: false,
      didOpen: () => {
        // === Configura límites solo en el comentario adicional ===
        const baseLen = ($('#tipComen').val() || '').toString().length;
        const sepLen = baseLen > 0 ? 3 : 0;
        const remaining = Math.max(0, MAX_CMT - baseLen - sepLen);

        const $ta = $('#comentarioAdic');
        $ta.attr('maxlength', remaining);

        // Enforce max length si usas tu helper
        if (typeof enforceMaxLen === 'function') enforceMaxLen($ta, remaining);
      }
    }).then((result) => {
      if (!result.isConfirmed) return;
        const comentarioLibreDoc = $('#comentarioLibreDoc').val() || '';
        const extra = ($('#comentarioAdic').val() || '').toString().trim();
        const base = ($('#tipComen').val() || '').toString();
        const sep = base && extra ? ' | ' : '';

        // === Concatenamiento igual que antes ===
        $('#tipComen').val((base + sep + extra).slice(0, MAX_CMT));

        // === Bloque de datos generales intacto ===
        const nz = (v, alt = '') => v ?? alt;
        const getVal = (sel) => nz($(sel).val(), '');
        const getData = (sel, attr) => nz($(sel).find('option:selected').data(attr), '');
        const getDataOrVal = (sel, attr) => {
        const d = $(sel).find('option:selected').data(attr);
          return d ?? getVal(sel);
        };

      // 2) Recolectar datos generales (TU BLOQUE ACTUAL, intacto)
      const datosGenerales = {
        // ====== Identificación y fechas ======
        empresaId,
        nmem: NMEM,
        fecha: getVal('#fecha') || hoyISO(),
        fechaHoy: getVal('#fechaHoy'),

        // Folio y Factura
        suRefer: ($('#suRefer').val() || $('#numFactura').val() || $('#nofactura').val() || '').toString().trim(),
        camentarioDoc: getVal('#tipComen'),
        comentario_doc_libre: comentarioLibreDoc,

        // ====== Cabecera / clasificaciones ======
        tipoCapex: getVal('#tipoCapex'),
        tipoGasto: getVal('#tipoGasto'),
        tipoProdSA: getDataOrVal('#tipoProdSA', 'esimpu'),

        // ====== Proveedor principal
        tipoProve: $('#tipoProve').val() || '',
        nombreProvedor: getDataOrVal('#tipoProve', 'nombreprovee'),
        tipoProve_Clave: $('#tipoProve').val() || '',
        tipoProve_Nombre: getDataOrVal('#tipoProve', 'nombreprovee'),

        // ====== Proyecto / Presupuesto
        tipoProyec: getDataOrVal('#tipoProyec', 'nomproyecto'),
        tipoProyec_Id: $('#tipoProyec').val() || '',
        tipoProyec_Nombre: getDataOrVal('#tipoProyec', 'nomproyecto'),
        tipoPresu: getDataOrVal('#tipoPresu', 'monto'),
        tipoPresu_Id: (getData('#tipoPresu', 'id') || $('#tipoPresu').val() || ''),
        tipoPresu_Nombre: ($('#tipoPresu option:selected').text() || '').trim(),
        tipoPresu_Monto: getDataOrVal('#tipoPresu', 'monto'),

        // ====== Zona
        tipoZona: ($('#tipoZona option:selected').text() || getVal('#tipoZona')).trim(),

        // ====== Supervisor / Técnico
        tipoSuper1: $('#tipoSuper').val() || '',
        tipoSuper1_Clave: $('#tipoSuper').val() || '',
        tipoSuper1_Texto: ($('#tipoSuper option:selected').text() || '').trim(),
        tipoSuper1_Nombre: (getData('#tipoSuper','nombre') || ($('#tipoSuper option:selected').text()||'').split(' - ').slice(1).join(' - ').trim()),

        tipoTec: ($('#tipoTec option:selected').data('tecnico') || $('#tipoTec').val() || '').toString().trim(),
        tipoTec_Texto: ($('#tipoTec option:selected').text() || '').trim(),

        // ====== Números operativos
        toneladas: $('#toneladas').val() || '',
        garantia: $('.garantia-check').is(':checked') ? 'Si' : 'No',
        tipoEconomi: getDataOrVal('#tipoEconomi', 'ecoid'),
        tipoEconomi_Id: getDataOrVal('#tipoEconomi', 'ecoid') || '',
        tipoEconomi_Clave: (($('#tipoEconomi option:selected').text() || '').split(' - ')[0] || '').trim(),
        tipoEconomi_Nombre: (($('#tipoEconomi option:selected').text() || '').split(' - ')[1] || '').trim(),
        tipoInciden: getVal('#tipoInciden'),

        // ====== Área / Departamento
        tipoArea: getDataOrVal('#tipoArea', 'nomare'),
        tipoArea_Id: $('#tipoArea').val() || '',
        tipoArea_Nombre: getDataOrVal('#tipoArea', 'nomare'),
        tipoDepartamento: $('#tipoDepart').val() || '',

        // ====== Vehículo / Elaboró / Semana / Gerente / Vuelta
        tipoVehi: getVal('#tipoVehi'),
        elaboro: elaboroVal(),
        semana: $('.semanaDocin').val(),
        tipoGerente: $('#tipoGerente').val() || '',
        tipoGerente_Clave: $('#tipoGerente').val() || '',
        tipoGerente_Texto: ($('#tipoGerente option:selected').text() || '').trim(),
        tipoGerente_Nombre: (getData('#tipoGerente','nombre') || ($('#tipoGerente option:selected').text()||'').split(' - ').slice(1).join(' - ').trim()),
        tipoVuelta: getVal('#tipoVuelta'),
        cuadrilla: getVal('#idCuadri'),

        // ====== Enviar a (Proveedor)
        enviarAProve: $('#enviarAProve').val() || '',
        enviarAProveNombre: getDataOrVal('#enviarAProve', 'nombreprovee'),
        enviarAProve_Clave: $('#enviarAProve').val() || '',
        enviarAProve_Nombre: getDataOrVal('#enviarAProve', 'nombreprovee'),

        // ====== Moneda
        tipoMone: getVal('#tipoMone'),
        tipoMoneda: getVal('#tipoMone'),
        tipoMone_Nombre: ($('#tipoMone option:selected').text() || '').trim(),
        // cambioMoneda: getData('#tipoMone', 'cambio') || '',
        cambioMoneda: getVal('#tCambio'),

        // ====== Sistema / totales / comentario
        fechaAplicacion: nowForDatetimeLocal(),
        folioSae: nz(folioSaeI, ''),
        folioSaeP: folioSaeP,
        subtotal: cleanNumber($('#subtotal').text()),
        retISR: cleanNumber($('#retISR').text()),
        retIVA: cleanNumber($('#retIVA').text()),
        impuestos: cleanNumber($('#impuestos').text()),
        total: cleanNumber($('#total').text()),
        tiempoinicial: nz(tiempoinicial, ''),

      };

      // 3) Partidas (igual que lo tienes)
      const partidas = [];
      $('#tabla-partidas tbody tr').each(function () {
        const $tr = $(this);
        const producto  = ($tr.find('.producto').val() || '').trim();
        const cantidad  = toNumber($tr.find('.cantidad').val());
        const costo     = toNumber($tr.find('.costo').val());
        const retisr    = toNumber($tr.find('.retisr').val());
        const retiva    = toNumber($tr.find('.retiva').val());
        const ivaiva    = toNumber($tr.find('.ivaiva').val());
        const subtotal  = toNumber($tr.find('.subtotal').val());
        const unidad    = ($tr.find('.unidad').val() || $tr.find('.unidad option:selected').text() || '').trim();
        const comentario= ($tr.data('comentario') || '').toString();
        const comentario_libre = ($tr.data('comentario_libre') || '').toString();

        // Si la partida tiene datos válidos, la agregamos.
        const tieneProducto = producto !== '';
        const tieneCantidad = !isNaN(cantidad) && cantidad > 0;
        const tieneCosto = !isNaN(costo) && costo > 0;

        if (tieneProducto && tieneCantidad && tieneCosto) {
          partidas.push({ producto, cantidad, costo, retisr, retiva, ivaiva, subtotal, comentario, comentario_libre, unidad });
        } else {
          // 🧹 Eliminar fila vacía de la tabla
          $tr.remove();
        }
      });

      // ===== Reglas que ya tienes =====
      if (!datosGenerales.tipoCapex || String(datosGenerales.tipoCapex).trim() === '') {
        Swal.fire({ icon: 'warning', title: 'Falta Tipo de CAPEX', text: 'Debes seleccionar o escribir un Tipo de CAPEX.' });
        return;
      }
      if (!partidas.length) {
        Swal.fire({ icon: 'warning', title: 'Sin partidas', text: 'Agrega al menos una partida antes de guardar.' });
        return;
      }
      // Si no queda ninguna partida válida, simplemente no enviamos nada
      if (partidas.length === 0) {
        console.warn('⚠️ No hay partidas válidas para guardar.');
        return;
      }
      // === NUEVO: Recortes defensivos ANTES de enviar ===
      datosGenerales.camentarioDoc = (datosGenerales.camentarioDoc || '').toString().slice(0, MAX_CMT);
      partidas.forEach(p => { p.comentario = (p.comentario || '').toString().slice(0, MAX_CMT); });

      // Guarda datos en mysql
      $.ajax({ 
        url: 'modelos_sae/guardar_gastos.php',
        type: 'POST', 
        dataType: 'json',
        data: { 
          datos: JSON.stringify({ generales: datosGenerales, partidas }), 
          empresa: NMEM,comentarioLibreDoc: comentarioLibreDoc, moduloCapex: MODUCX,
          nombreCapex: NOMBCX,
        }, 
        success:async function(respm) {
          let r = respm; if (typeof r === 'string') { 
            try { r = JSON.parse(r); } catch { r = { status: 'error', message: respm }; } 
          } 
          const ok = r && (r.status === 'ok' || r.ok === true || r.success === true); 
          if (ok) {
            $.ajax({ 
              url: apiProxy('set_gatosSae_api.php'),
              type: 'POST', 
            data: JSON.stringify({
                datos: { generales: datosGenerales, partidas },
                empresa: NMEM,
                comentarioLibreDoc:comentarioLibreDoc,
                moduloCapex: MODUCX,
                nombreCapex: NOMBCX
              }),
              contentType: 'application/json; charset=utf-8',
              dataType: 'json',

              success: async function (resp) { 
                let r = resp; if (typeof r === 'string') { 
                  try { r = JSON.parse(r); } catch { r = { status: 'error', message: resp }; } 
                } 
                const ok = r && (r.status === 'ok' || r.ok === true || r.success === true); 
                
                if (ok) { 
                  if (r.folioSaeP) folioSaeP = r.folioSaeP; 
                  if (r.folioSaeI) folioSaeI = r.folioSaeI; 
                  if (r.folio) datosGenerales.folioSae = r.folio; 
                  // === NUEVO: Crear contenedor temporal fuera del Swal === 
                  const htmlResumen = buildResumenHTML(datosGenerales, partidas); 
                  let tempDiv = document.getElementById('tempPDFDiv'); 
                  if (!tempDiv) { 
                    tempDiv = document.createElement('div'); 
                    tempDiv.id = 'tempPDFDiv'; 
                    tempDiv.style.position = 'absolute'; 
                    tempDiv.style.left = '-9999px'; 
                    tempDiv.style.top = '0'; 
                    document.body.appendChild(tempDiv); 
                  } 
                  tempDiv.innerHTML = htmlResumen; 
                  // Tomar el elemento imprimible fuera del Swal 
                  const el = tempDiv.querySelector('#resumenPrintable'); 
                  el.style.paddingBottom = '60px';
                  try { 
                    // === Generar PDF desde HTML externo (multipágina + márgenes) === 
                    const { jsPDF } = window.jspdf || {}; 
                    const canvas = await html2canvas(el, { scale: 1, useCORS: true }); 
                        
                    const pdf = new jsPDF('p', 'pt', 'a4'); 
                    const pageWidth = pdf.internal.pageSize.getWidth(); 
                    const pageHeight = pdf.internal.pageSize.getHeight(); 
                    
                    // Márgenes 
                    const margin = 36; 
                    const usableWidth = pageWidth - margin * 2; 
                    const usableHeight = pageHeight - margin * 2; 
                    const imgWidthPx = canvas.width; 
                    const imgHeightPx = canvas.height; 
                    const scale = usableWidth / imgWidthPx; 

                    // === CORREGIDO: división de canvas sin cortar totales ===
                    const pageHeightPx = usableHeight / scale; // altura de página en píxeles del canvas
                    let yPx = 0;
                    let pageNum = 0;

                    // Margen de seguridad inferior para no cortar texto
                    const bottomSafeMargin = 80; // píxeles
                    const lastSectionStart = imgHeightPx - (pageHeightPx - bottomSafeMargin);

                    while (yPx < imgHeightPx) {
                      const sliceCanvas = document.createElement('canvas');
                      sliceCanvas.width = imgWidthPx;

                      // Si ya estamos cerca del final, renderiza el resto completo en una sola página
                      if (yPx >= lastSectionStart) {
                        sliceCanvas.height = imgHeightPx - yPx;
                      } else {
                        sliceCanvas.height = Math.min(pageHeightPx - bottomSafeMargin, imgHeightPx - yPx);
                      }

                      const ctx = sliceCanvas.getContext('2d');
                      ctx.drawImage(
                        canvas,
                        0, yPx, imgWidthPx, sliceCanvas.height,
                        0, 0, imgWidthPx, sliceCanvas.height
                      );

                      const sliceImg = sliceCanvas.toDataURL('image/jpeg');
                      if (pageNum > 0) pdf.addPage();
                      pdf.addImage(sliceImg, 'JPEG', margin, margin, usableWidth, sliceCanvas.height * scale);
                      yPx += sliceCanvas.height; // avanzar
                      pageNum++;
                    }

                    // === Convertir a base64 limpio === 
                    const pdfBase64 = pdf.output('datauristring').split(',')[1]; 
                    const nombrePDF = `Resumen_${(datosGenerales.folioSae || 'SinFolio')}_${new Date().toISOString().slice(0,10)}.pdf`;
                    const folioAda = datosGenerales.folioSae;
                    const pdfBlob = pdf.output('blob');
                    
                    const formData = new FormData();

                    formData.append('pdf', pdfBlob, nombrePDF);
                    formData.append('folioAda', folioAda);
                    formData.append('NMEM', NMEM);
                    formData.append('accion', 'guardar');
                    formData.append('moduloCapex', MODUCX);
                    formData.append('nombreCapex', NOMBCX);
                
                    await $.ajax({
                      url: apiProxy('set_guardarpdf_api.php'),
                      type: 'POST',
                      processData: false,
                      contentType: false,
                      data: formData,
                      success: function (respPDF) {
                        console.log('✅ PDF guardado automáticamente:', respPDF);
                      },
                      error: function (xhr) {
                        console.warn('⚠️ Error al guardar el PDF automáticamente', xhr.responseText);
                      }
                    }); 
                  } catch (err) { 
                    console.error('❌ Error generando o guardando PDF:', err); 
                  } // Mostrar Swal de resumen (PDF manual y print) 
                  showResumenSwal(datosGenerales, partidas); 
                  return; 
                } 
                Swal.fire({ icon:'error', title:'Error al guardar', text: r && (r.message||r.msg) ? String(r.message||r.msg) : 'Sin detalle' }); 
            }, error: function (xhr) { 
              Swal.fire({ icon:'error', title:'Error en el servidor', text: (xhr && xhr.responseText) ? String(xhr.responseText).slice(0,500) : 'Ocurrió un error al guardar' });
            } 
            });
          }
        }
      });
      // 4) Guardado (tu endpoint)


    });
  });


  // =============== Neutralizar cascadas antiguas (NO-OP) ===============
  $(document).off('change', '#tipoProyec').on('change', '#tipoProyec', function(){ /* no-op */ });
  $(document).off('change', '#tipoPresu').on('change', '#tipoPresu', function(){ /* no-op */ });

  // =============== CAPEX cambia con partidas creadas ===============
  (function protegerCambioCapex() {
    let capexPrevio = $('#tipoCapex').val();
    $(document).on('change', '#tipoCapex', function () {
      const nuevo = $(this).val();
      const tienePartidas = $('#tabla-partidas tbody tr').length > 0;
      if (tienePartidas && capexPrevio && capexPrevio !== nuevo) {
        if (confirm('Cambiar el tipo de CAPEX borrará todas las partidas actuales. ¿Deseas continuar?')) {
          $('#tabla-partidas tbody').empty();
          crearFilaNueva();
          actualizarConsecutivos();
          capexPrevio = nuevo;
        } else {
          $(this).val(capexPrevio).trigger('change.select2');
        }
      } else {
        capexPrevio = nuevo;
      }
    });
  })();

  $(document).on('click', '.btnalta', function () {
    const idEm = $(this).attr('data-id-empresa');
    const nomEm = $(this).attr('data-nom-empresa');
    const nomEmEncoded = encodeURIComponent(nomEm);
    window.location = 'datos.php?nmem=' + idEm + '&empre=' + nomEmEncoded;
  });

  // =====================================================================
  // ======================= RESUMEN EN SWEETALERT ========================
  // =====================================================================

  const EMPRESA_NOMBRE = (new URLSearchParams(window.location.search).get('empre') || 'Empresa');
  const EMPRESA_ID     = (new URLSearchParams(window.location.search).get('nmem') || '');
  const FORMATO_FECHA  = (iso) => {
    if (!iso) return '';
    const d = new Date(iso);
    const two = (n) => String(n).padStart(2,'0');
    return `${two(d.getDate())}/${two(d.getMonth()+1)}/${d.getFullYear()} ${two(d.getHours())}:${two(d.getMinutes())}`;
  };
  const MONEDA = (v) => (Number(v)||0).toLocaleString('es-MX',{minimumFractionDigits:2, maximumFractionDigits:2});

  function buildResumenHTML(g, partidas) {
    const EMPRESA_NOMBRE = (new URLSearchParams(window.location.search).get('empre') || 'Empresa');
    const EMPRESA_ID     = (new URLSearchParams(window.location.search).get('nmem') || '');
    const badge = (EMPRESA_NOMBRE||'E').toString().slice(0,2).toUpperCase();

    const FORMATO_FECHA = (iso) => {
      if (!iso) return '';
      const d = new Date(iso);
      const two = (n) => String(n).padStart(2,'0');
      return `${two(d.getDate())}/${two(d.getMonth()+1)}/${d.getFullYear()} ${two(d.getHours())}:${two(d.getMinutes())}`;
    };
    const MONEDA = (v) => (Number(v)||0).toLocaleString('es-MX',{minimumFractionDigits:2, maximumFractionDigits:2});

    const datos = (k,v,span2=false) => `
      <div class="item ${span2?'span-2':''}">
        <span class="k">${k}</span>
        <span class="v">${(v ?? '') === '' ? '—' : String(v)}</span>
      </div>`;

      const filasPartidas = (partidas||[]).map((p, idx) => `
        <tr>
          <td>${(idx+1)}</td>
          <td>${p.producto}</td>
          <td>${p.unidad || ''}</td>
          <td class="num">${MONEDA(p.costo)}</td>
          <td class="num">${p.cantidad}</td>
          <td class="num">${MONEDA(p.subtotal)}</td>
        </tr>
        ${
          (p.comentario || p.comentario_libre) ? `
          <tr class="comentario-fila">
            <td></td>
            <td colspan="5" style="font-style:italic; color:#374151; background:#f9fafb;">
              ${p.comentario ? `Comentario: ${p.comentario}` : ''}
              ${p.comentario && p.comentario_libre ? ' · ' : ''}
              ${p.comentario_libre ? `Comentario libre: ${p.comentario_libre}` : ''}
            </td>
          </tr>` : ''
        }
      `).join('');



    return `
    <div id="resumenDoc">
      <style>
        .page { max-width: 794px; margin: 0 auto; background:#fff; color:#111827; font-family: system-ui,-apple-system,"Segoe UI",Roboto,Ubuntu,"Helvetica Neue",Arial; line-height:1.35; }
        .resumen-header{display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:14px}
        .resumen-brand{display:flex;gap:10px;align-items:center}
        .resumen-badge{width:36px;height:36px;border-radius:9px;background:#0f172a;color:#fff;display:grid;place-items:center;font-weight:700}
        .resumen-title{margin:0;font-size:20px;letter-spacing:.2px}
        .resumen-sub{font-size:12px;color:#6b7280;margin-top:2px}
        .resumen-meta{font-size:12px;color:#6b7280;text-align:right}
        .seccion-title{font-weight:700;margin:10px 0 8px;color:#0f172a;font-size:14px}
        .datos-grid{display:grid;grid-template-columns:1fr 1fr;gap:0px 18px;margin-bottom:12px}
        .datos-grid .item{border-bottom:1px solid #e5e7eb;padding:4px 0}
        .datos-grid .item{display:grid;grid-template-columns:180px 1fr;align-items:center;column-gap:12px}
        .datos-grid .k{font-weight:600;color:#374151;white-space:nowrap}
        .datos-grid .v{color:#111827;text-align:left;word-break:break-word;overflow-wrap:anywhere}
        .datos-grid .item.span-2{grid-column:1 / -1}
        .tabla-partidas{width:100%;border-collapse:collapse;font-size:12px;margin-top:6px}
        .tabla-partidas th,.tabla-partidas td{border:1px solid #e5e7eb;padding:4px 6px}
        .tabla-partidas th{background:#f3f4f6;color:#0f172a;font-weight:700;text-transform:uppercase;letter-spacing:.3px}
        .tabla-partidas .num{text-align:right;white-space:nowrap}
        .totales{margin-top:5rem;width:260px;margin-left:auto;font-size:13px;margin-right: 13px;}
        .totales .row{display:flex;justify-content:space-between;padding:3px 6px;border-bottom:1px solid #e5e7eb}
        .totales .row.total{margin-top:6px;background:#0f172a;color:#fff;font-weight:800;border-radius:6px;border:0}
        /* Evitar que se recorten comentarios largos */
          .datos-grid .v {
            white-space: normal;
            word-break: break-word;
            overflow-wrap: anywhere;
          }

          /* Para Observaciones/Comentario largo */
          .datos-grid .item:nth-child(n) .v {
            max-width: 100%;
          }
        @media print{
          @page { size: A4 portrait; margin: 12mm; }
          .page{print-color-adjust:exact;-webkit-print-color-adjust:exact}
          .tabla-partidas th{background:#f3f4f6 !important}
        }
      </style>

      <div class="page resumen-wrap" id="resumenPrintable">
        <div class="resumen-header">
          <div class="resumen-brand">
            <div class="resumen-badge">${badge}</div>
            <div>
              <h1 class="resumen-title">${EMPRESA_NOMBRE}</h1>
              <div class="resumen-sub">Solicitud / Comprobante de Gasto</div>
            </div>
          </div>
          <div class="resumen-meta">
            <div><strong>Folio:</strong> ${g.folioSae || '—'}</div>
            <div><strong>Generado:</strong> ${FORMATO_FECHA(new Date().toISOString())}</div>
          </div>
        </div>

        <div class="seccion-title">Datos Generales</div>
        <div class="datos-grid">
          ${datos('Empresa', `${EMPRESA_NOMBRE} (ID ${EMPRESA_ID})`)}
          ${datos('Folio SAE', g.folioSae || '—')}

          ${datos('Tipo de gasto', g.tipoGasto || '—')}
          ${datos('Tipo de CAPEX', g.tipoCapex || '—')}
          ${datos('Proveedor', g.tipoProve_Clave ? `${g.tipoProve_Clave} - ${g.tipoProve_Nombre}` : (g.nombreProvedor || '—'))}
          ${datos('Número de Factura', g.suRefer || '—')}

          ${datos('Fecha de aplicación', g.fechaAplicacion ? FORMATO_FECHA(g.fechaAplicacion) : '—')}
          ${datos('Moneda', 'Pesos')}

          ${datos('Tipo de cambio', g.cambioMoneda || '—')}

          ${datos('Proyecto', g.tipoProyec_Nombre || g.tipoProyec || '—')}
          ${datos('Presupuesto', g.tipoPresu_Nombre || g.tipoPresu || '—')}

          ${datos('Zona', g.tipoZona || '—')}
          ${datos('Supervisor', g.tipoSuper1_Texto || g.tipoSuper1_Nombre || g.tipoSuper1 || '—')}
          ${datos('Técnico/Responsable', g.tipoTec_Texto || g.tipoTec || '—')}
          ${datos('Garantía', g.garantia || '—')}

          ${datos('Peso TN', g.toneladas || '—')}
          ${datos('No Económico', (g.tipoEconomi_Clave ? `${g.tipoEconomi_Clave} - ${g.tipoEconomi_Nombre}` : g.tipoEconomi) || '—')}
          ${datos('Folio Incidencia', g.tipoInciden || '—')}
          ${datos('Área de Manto', g.tipoArea_Nombre || g.tipoArea || '—')}
          ${datos('Comentario libre', g.comentario_doc_libre || '—', true)}

          ${datos('Departamento', g.tipoDepartamento || '—')}
          ${datos('Vehículo', g.tipoVehi || '—')}
          ${datos('Elaboró', g.elaboro || '—')}
          ${datos('Semana', g.semana || '—')}

          ${datos('Gerente', g.tipoGerente_Texto || g.tipoGerente_Nombre || g.tipoGerente || '—')}
          ${datos('Vuelta', g.tipoVuelta || '—')}
          ${datos('Enviar a (Proveedor)', g.enviarAProve_Clave ? `${g.enviarAProve_Clave} - ${g.enviarAProve_Nombre}` : (g.enviarAProve_Nombre || g.enviarAProve || '—'))}

          ${datos('Comentario', g.camentarioDoc || '—', true)}
        </div>



        <div class="seccion-title">Partidas</div>
        <table class="tabla-partidas">
          <thead>
            <tr>
              <th>#</th>
              <th>Producto</th>
              <th>Unidad</th>
              <th>Costo</th>
              <th>Cantidad</th>
              <th>Importe</th>
            </tr>
          </thead>
          <tbody>${filasPartidas}</tbody>
        </table>

        <div class="totales">
          <div class="row"><span>Subtotal</span><span>${MONEDA(g.subtotal)}</span></div>
          <div class="row"><span>Retención ISR</span><span>${MONEDA(g.retISR)}</span></div>
          <div class="row"><span>Retención IVA</span><span>${MONEDA(g.retIVA)}</span></div>
          <div class="row"><span>Impuestos (IVA)</span><span>${MONEDA(g.impuestos)}</span></div>
          <div class="row total"><span>Total</span><span>${MONEDA(g.total)}</span></div>
        </div>
        <div style="height:16px;"></div>

      </div>
    </div>`;
  }

  async function descargarPDFDesdeHTML(el, nombreBase = 'Resumen') {
    const { jsPDF } = window.jspdf || {};
    if (!el || !jsPDF) return;

    // Guardar estilos originales
    const original = {
      background: el.style.background,
      maxWidth: el.style.maxWidth,
      paddingBottom: el.style.paddingBottom,
    };

    // Forzar fondo blanco, ancho A4 y añadir un padding inferior para que no se corte la última fila
    el.style.background = '#ffffff';
    el.style.maxWidth = '794px';
    const extraBottomPadPx = 28; // acolchado para proteger el bloque de totales
    el.style.paddingBottom = (parseInt(getComputedStyle(el).paddingBottom || '0', 10) + extraBottomPadPx) + 'px';

    // Render del HTML a canvas
    const canvas = await html2canvas(el, {
      scale: 2,
      useCORS: true,
      windowWidth: el.scrollWidth,
      windowHeight: el.scrollHeight,
      scrollX: 0,
      scrollY: 0
    });

    const canvasWidthPx  = canvas.width;
    const canvasHeightPx = canvas.height;

    const pdf = new jsPDF('p', 'pt', 'a4');

    const pageWidthPt   = pdf.internal.pageSize.getWidth();
    const pageHeightPt  = pdf.internal.pageSize.getHeight();
    const marginPt      = 24; // un poco más de margen para evitar cortes
    const targetWidthPt = pageWidthPt - marginPt * 2;

    // Escala punto/px para ajustar el ancho a la página
    const scalePtPerPx   = targetWidthPt / canvasWidthPx;

    // Altura efectiva de contenido por página en PX (ligero “-2” para evitar off-by-one)
    const targetHeightPt = pageHeightPt - marginPt * 2;
    const pageHeightPx   = Math.floor(targetHeightPt / scalePtPerPx) - 2;

    let yPx = 0;
    let first = true;

    while (yPx < canvasHeightPx) {
      const sliceHeightPx = Math.min(pageHeightPx, canvasHeightPx - yPx);

      const pageCanvas = document.createElement('canvas');
      pageCanvas.width  = canvasWidthPx;
      pageCanvas.height = sliceHeightPx;

      const ctx = pageCanvas.getContext('2d');
      ctx.drawImage(canvas, 0, yPx, canvasWidthPx, sliceHeightPx, 0, 0, canvasWidthPx, sliceHeightPx);

      const img = pageCanvas.toDataURL('image/png');

      if (!first) pdf.addPage();

      // Pequeño ajuste de altura dibujada para evitar que la última línea toque el borde
      const drawHeightPt = sliceHeightPx * scalePtPerPx - 1;

      pdf.addImage(img, 'PNG', marginPt, marginPt, targetWidthPt, drawHeightPt);

      yPx += sliceHeightPx;
      first = false;
    }

    // Restaurar estilos
    el.style.background   = original.background;
    el.style.maxWidth     = original.maxWidth;
    el.style.paddingBottom= original.paddingBottom;

    // Nombre del archivo
    const EMPRESA_NOMBRE = (new URLSearchParams(window.location.search).get('empre') || 'Empresa');
    const nombre = `${nombreBase}_${(EMPRESA_NOMBRE||'Empresa').replace(/\s+/g,'_')}_${(new Date().toISOString().slice(0,10))}.pdf`;
    pdf.save(nombre);
  }


  function imprimirHTML(rootEl) {
    const html = rootEl?.innerHTML || '';
    const w = window.open('', '_blank', 'width=1024,height=768');
    w.document.write(`
      <html>
        <head><meta charset="utf-8" /><title>Impresión</title></head>
        <body style="margin:0;background:#fff;">${html}</body>
      </html>`);
    w.document.close();
    w.focus();
    setTimeout(() => { w.print(); w.close(); }, 200);
  }

  function showResumenSwal(datosGenerales, partidas) {
    const htmlResumen = buildResumenHTML(datosGenerales, partidas);
    Swal.fire({
      title: 'Resumen de Solicitud',
      html: `
        <div id="contenedorResumenSwal" style="text-align:left;">
          ${htmlResumen}
          <div class="swal-actions" style="display:flex;gap:8px;justify-content:space-evenly;margin-top:12px;">
            <button id="btnSwalAdj"  type="button" class="swal2-confirm swal2-styled">Adjuntar Archivo</button>
            <button id="btnSwalPdf"  type="button" class="swal2-confirm swal2-styled">Descargar PDF</button>
            <button id="btnSwalPrint" type="button" class="swal2-deny swal2-styled" style="background:#0d6efd !important;">Imprimir</button>
          </div>
        </div>
      `,
      width: '90%',
      showConfirmButton: false,
      showDenyButton: false,
      showCancelButton: true,
      cancelButtonText: 'Cerrar',
      allowOutsideClick: false,
      allowEscapeKey: false,
      allowEnterKey: false,
      didOpen: () => {
        const wrapper   = document.querySelector('#contenedorResumenSwal #resumenDoc');
        const printable = wrapper.querySelector('#resumenPrintable');
        const btnPdf    = document.getElementById('btnSwalPdf');
        const btnPrint  = document.getElementById('btnSwalPrint');
        btnPdf?.addEventListener('click', async (e) => { e.preventDefault(); await descargarPDFDesdeHTML(printable, 'Resumen'); });
        btnPrint?.addEventListener('click', (e) => { e.preventDefault(); imprimirHTML(wrapper); });

        const btnAdj = document.getElementById('btnSwalAdj');
        btnAdj?.addEventListener('click', async (e) => {
        e.preventDefault();

        // Crear input de archivo dinámicamente
        const inputFile = document.createElement('input');
        inputFile.type = 'file';
        inputFile.accept = '*/*'; // o '.pdf' si quieres limitarlo
        inputFile.style.display = 'none';
        document.body.appendChild(inputFile);

        inputFile.addEventListener('change', async () => {
          const file = inputFile.files[0];
          if (!file) return;

          const fileName = file.name;

          // === Validar caracteres especiales y longitud ===
          const regexValido = /^[a-zA-Z0-9_\-\.]+$/;
          if (!regexValido.test(fileName)) {
            Swal.showValidationMessage('❌ El nombre del archivo contiene caracteres no permitidos. Usa solo letras, números, guiones o puntos.');
            inputFile.remove();
            return;
          }
          if (fileName.length > 50) {
            Swal.showValidationMessage('⚠️ El nombre del archivo no debe superar los 50 caracteres.');
            inputFile.remove();
            return;
          }

          // === Ruta específica (opcional, ejemplo de apertura o validación) ===
          //const rutaDestino = '//Desarrollo/dacaspel/Documentos digitales/Deposito29';
          const rutaDestino = 'Descargas';
          console.log('📁 Ruta destino:', rutaDestino);

          const formData = new FormData();
          formData.append('pdf', file);
          formData.append('folioAda', datosGenerales.folioSae || '');
          formData.append('NMEM', NMEM);
          formData.append('accion', 'adjuntar');

          Swal.fire({
            title: 'Subiendo archivo...',
            text: 'Por favor espera unos segundos',
            allowOutsideClick: false,
            didOpen: () => Swal.showLoading(),
          });

          try {
            const resp = await $.ajax({
              url: apiProxy('set_guardarpdf_api.php'),
              type: 'POST',
              processData: false,
              contentType: false,
              data: formData,
            });

            Swal.fire({
              icon: 'success',
              title: 'Archivo guardado correctamente',
              text: resp?.message || 'El archivo fue adjuntado e insertado en la base de datos.',
            }).then(() => {
              location.reload();
            });

            console.log('✅ Archivo adjuntado:', resp);
          } catch (err) {
            console.error('❌ Error al subir archivo:', err);
            Swal.fire({
              icon: 'error',
              title: 'Error al adjuntar',
              text: 'No se pudo guardar el archivo. Ver consola para más detalles.',
            });
          } finally {
            inputFile.remove();
          }
      });

      // Disparar selector
      inputFile.click();
        });
      },
      willClose: () => { location.reload(); }
    });
  }

  // Alias por compatibilidad
  function mostrarResumenGuardado(_r, g, partidas){ showResumenSwal(g, partidas); }

  // Catálogo de técnicos (independiente)
  function cargarTecnicosGlobal() {
    const $el = $('#tipoTec');
    if (!$el.length) return;
    if (!$el.data('select2')) initSelect2($el);

    $.ajax({
      url: 'modelos_sae/get_datosSae.php',
      type: 'POST',
      data: { accion: 'tipoTec', tecid: '', empresa: NMEM },
      success: function (resp) {
        const tecnicos = JSON.parse(resp) || [];
        fillSelect(
          $el,
          tecnicos,
          (t) => `
            <option value="${t.id}"
                    data-tecnico="${t.nombre || ''}"
                    data-abtecni="${t.abreviat || ''}"
                    data-supervisor="${t.supervisor || ''}"
                    data-ruta="${t.ruta || ''}">
              ${t.cve_tecnico} - ${t.nombre} ${t.ap_paterno} ${t.ap_materno || ''}
            </option>`
        );
      }
    });
  }

});
