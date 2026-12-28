/**
 * Suggestions for the city and the street in Israel, from the government's open lists.
 *
 * Nothing is loaded before the visitor enters the city or the street. The fields stay free text, so an
 * address that is not in the lists, or a list that does not answer, never stops an order.
 */
const API = 'https://data.gov.il/api/3/action/datastore_search';
const CITIES = '5c78e9fa-c2e2-4771-93ff-7f400a12f7ba';
const STREETS = 'a7296d1a-f8c9-4b70-96c2-6ebb4352f8e3';
const CITY = 'שם_ישוב';
const STREET = 'שם_רחוב';

const loads = {};
const clean = (text) => String(text ?? '').replace(/\s+/g, ' ').trim();

/** Rows of a list. A failed load is forgotten, so the next entry to the field tries again. */
const load = (key, resource, query) => {
  if (!loads[key]) {
    const params = new URLSearchParams({ resource_id: resource, limit: 32000 });
    if (query) params.set('q', JSON.stringify(query));
    loads[key] = fetch(`${API}?${params}`)
      .then((response) => (response.ok ? response.json() : Promise.reject(new Error(response.status))))
      .then((data) => data.result.records)
      .catch(() => { delete loads[key]; return []; });
  }
  return loads[key];
};

const fill = (input, names) => {
  const id = `${input.id}_list`;
  let list = document.getElementById(id);
  if (!list) {
    list = document.createElement('datalist');
    list.id = id;
    input.after(list);
    input.setAttribute('list', id);
  }
  list.replaceChildren(...[...new Set(names)].filter(Boolean).map((name) => {
    const option = document.createElement('option');
    option.value = name;
    return option;
  }));
};

const cities = async (input) => {
  if (input.list?.options.length) return;
  fill(input, (await load('cities', CITIES)).map((row) => clean(row[CITY])));
};

const streets = async (city, input) => {
  const name = clean(city.value);
  if (input.dataset.city === name) return;
  input.dataset.city = name;
  if (input.list) fill(input, []);
  if (!name) return;
  const rows = await load(`streets ${name}`, STREETS, { [CITY]: name });
  // Another city was chosen in the meantime.
  if (input.dataset.city !== name) return;
  if (!rows.length) delete input.dataset.city;
  // The search also finds cities with a similar name.
  fill(input, rows.filter((row) => clean(row[CITY]) === name).map((row) => clean(row[STREET])));
};

export default () => {
  for (const group of ['billing', 'shipping']) {
    const city = document.getElementById(`${group}_city`);
    const street = document.getElementById(`${group}_address_1`);
    if (city?.type !== 'text' || !street) continue;
    // The previous plugin, while it is active, puts lists of its own.
    const other = () => [city, street].some((input) => input.hasAttribute('list') && input.getAttribute('list') !== `${input.id}_list`);
    const abroad = () => (document.getElementById(`${group}_country`)?.value || 'IL') !== 'IL';
    city.addEventListener('focus', () => { if (!other() && !abroad()) cities(city); });
    city.addEventListener('change', () => { if (!other() && !abroad()) streets(city, street); });
    street.addEventListener('focus', () => { if (!other() && !abroad()) streets(city, street); });
  }
};
