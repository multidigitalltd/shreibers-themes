/**
 * Suggestions for the city and the street in Israel, from the government's open lists.
 *
 * Nothing is loaded before the visitor enters the city or the street. The fields stay free text, so an
 * address that is not in the lists, or a list that does not answer, never stops an order.
 */
import combo from './_combo.js';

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

const fields = new Map();
const fill = (input, names) => {
  fields.get(input)?.(names);
  input.dataset.names = names.length;
};

const cities = async (input) => {
  if (Number(input.dataset.names)) return;
  fill(input, (await load('cities', CITIES)).map((row) => clean(row[CITY])));
};

const streets = async (city, input) => {
  const name = clean(city.value);
  if (input.dataset.city === name) return;
  input.dataset.city = name;
  fill(input, []);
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
    const other = () => [city, street].some((input) => input.hasAttribute('list'));
    if (other()) continue;
    // Prepared before the visitor writes: moving a field in use would close the phone's keyboard.
    [city, street].forEach((input) => fields.set(input, combo(input)));
    const country = document.getElementById(`${group}_country`);
    const abroad = () => (country?.value || 'IL') !== 'IL';
    country?.addEventListener('change', () => {
      if (!abroad()) return;
      delete street.dataset.city;
      [city, street].forEach((input) => fill(input, []));
    });
    city.addEventListener('focus', () => { if (!other() && !abroad()) cities(city); });
    city.addEventListener('change', () => { if (!other() && !abroad()) streets(city, street); });
    street.addEventListener('focus', () => { if (!other() && !abroad()) streets(city, street); });
  }
};
