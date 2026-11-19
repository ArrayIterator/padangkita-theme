// Builds assets/data/markets-catalog.json, the offline reference list for the Markets widget picker.
import { mkdir, writeFile } from 'node:fs/promises';

const headers = { Accept: 'application/json', 'User-Agent': 'Mozilla/5.0 (compatible; PadangkitaBuild)' };

async function json(url) {
  const response = await fetch(url, { headers });
  if (!response.ok) {
    throw new Error(`${url} responded with ${response.status}`);
  }
  return response.json();
}

const stocks = [
  ['^JKSE', 'IHSG', 'Jakarta Composite Index'], ['^JKLQ45', 'LQ45', 'LQ45 Index'],
  ['BBCA.JK', 'BBCA', 'Bank Central Asia'], ['BBRI.JK', 'BBRI', 'Bank Rakyat Indonesia'],
  ['BMRI.JK', 'BMRI', 'Bank Mandiri'], ['BBNI.JK', 'BBNI', 'Bank Negara Indonesia'],
  ['TLKM.JK', 'TLKM', 'Telkom Indonesia'], ['ASII.JK', 'ASII', 'Astra International'],
  ['UNVR.JK', 'UNVR', 'Unilever Indonesia'], ['GOTO.JK', 'GOTO', 'GoTo Gojek Tokopedia'],
  ['ANTM.JK', 'ANTM', 'Aneka Tambang'], ['ADRO.JK', 'ADRO', 'Adaro Energy'],
  ['ICBP.JK', 'ICBP', 'Indofood CBP'], ['BREN.JK', 'BREN', 'Barito Renewables'],
  ['^GSPC', 'S&P 500', 'United States'], ['^IXIC', 'Nasdaq', 'United States'],
  ['^DJI', 'Dow Jones', 'United States'], ['^N225', 'Nikkei 225', 'Japan'],
  ['^HSI', 'Hang Seng', 'Hong Kong'], ['^FTSE', 'FTSE 100', 'United Kingdom'],
  ['^STI', 'STI', 'Singapore'], ['^KLSE', 'KLCI', 'Malaysia'],
  ['AAPL', 'Apple', 'NASDAQ'], ['MSFT', 'Microsoft', 'NASDAQ'], ['NVDA', 'NVIDIA', 'NASDAQ'],
  ['GOOGL', 'Alphabet', 'NASDAQ'], ['AMZN', 'Amazon', 'NASDAQ'], ['META', 'Meta', 'NASDAQ'],
  ['TSLA', 'Tesla', 'NASDAQ'],
].map(([id, name, note]) => ({ id, name, note }));

const commodities = [
  ['GC=F', 'Gold futures'], ['SI=F', 'Silver futures'], ['PL=F', 'Platinum futures'], ['HG=F', 'Copper futures'],
  ['CL=F', 'Crude oil (WTI)'], ['BZ=F', 'Brent crude'], ['NG=F', 'Natural gas'], ['ZC=F', 'Corn'],
].map(([id, name]) => ({ id, name }));

const coins = await json(
  'https://api.coingecko.com/api/v3/coins/markets?vs_currency=usd&order=market_cap_desc&per_page=100&page=1',
);
const currencies = await json('https://api.frankfurter.dev/v1/currencies');

const catalog = {
  generated: new Date().toISOString().slice(0, 10),
  crypto: coins.map((coin) => ({
    id: coin.id,
    symbol: String(coin.symbol).toUpperCase(),
    name: coin.name,
    image: String(coin.image).replace('/large/', '/small/'),
  })),
  stocks,
  commodities,
  currencies: Object.entries(currencies).map(([code, name]) => ({ code, name })),
};

await mkdir('assets/data', { recursive: true });
await writeFile('assets/data/markets-catalog.json', `${JSON.stringify(catalog)}\n`);
console.log(`Markets catalog: ${catalog.crypto.length} coins, ${catalog.stocks.length} stocks, ${catalog.currencies.length} currencies`);
