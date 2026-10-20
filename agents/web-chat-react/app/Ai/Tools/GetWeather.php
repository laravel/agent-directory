<?php

namespace App\Ai\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Http;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;

class GetWeather implements Tool
{
    /**
     * The WMO 4677 weather codes reported by Open-Meteo.
     */
    protected const CONDITIONS = [
        0 => 'Clear sky', 1 => 'Mainly clear', 2 => 'Partly cloudy', 3 => 'Overcast',
        45 => 'Fog', 48 => 'Depositing rime fog',
        51 => 'Light drizzle', 53 => 'Moderate drizzle', 55 => 'Dense drizzle',
        56 => 'Light freezing drizzle', 57 => 'Dense freezing drizzle',
        61 => 'Slight rain', 63 => 'Moderate rain', 65 => 'Heavy rain',
        66 => 'Light freezing rain', 67 => 'Heavy freezing rain',
        71 => 'Slight snowfall', 73 => 'Moderate snowfall', 75 => 'Heavy snowfall', 77 => 'Snow grains',
        80 => 'Slight rain showers', 81 => 'Moderate rain showers', 82 => 'Violent rain showers',
        85 => 'Slight snow showers', 86 => 'Heavy snow showers',
        95 => 'Thunderstorm', 96 => 'Thunderstorm with slight hail', 99 => 'Thunderstorm with heavy hail',
    ];

    /**
     * Get the name the model calls the tool by.
     */
    public function name(): string
    {
        return 'get_weather';
    }

    /**
     * Get the description of the tool's purpose.
     */
    public function description(): string
    {
        return 'Get the live current weather and daily forecast for a city, from the Open-Meteo API.';
    }

    /**
     * Execute the tool.
     */
    public function handle(Request $request): string
    {
        $city = $request->string('city')->trim()->toString();
        $imperial = $request->string('units')->toString() === 'imperial';

        $search = $this->get('https://geocoding-api.open-meteo.com/v1/search', [
            'name' => $city, 'count' => 1, 'language' => 'en', 'format' => 'json',
        ]);

        if ($search === null) {
            return 'The Open-Meteo API is unavailable. Tell the user the lookup failed rather than guessing.';
        }

        if (($place = $search['results'][0] ?? null) === null) {
            return "No city named [{$city}] could be found. Ask the user to confirm the spelling, or to add a country.";
        }

        $weather = $this->get('https://api.open-meteo.com/v1/forecast', [
            'latitude' => $place['latitude'],
            'longitude' => $place['longitude'],
            'current' => 'temperature_2m,apparent_temperature,relative_humidity_2m,precipitation,weather_code,wind_speed_10m',
            'daily' => 'weather_code,temperature_2m_max,temperature_2m_min,precipitation_probability_max',
            'temperature_unit' => $imperial ? 'fahrenheit' : 'celsius',
            'wind_speed_unit' => $imperial ? 'mph' : 'kmh',
            'timezone' => 'auto',
            'forecast_days' => max(1, min(7, $request->integer('days', 3))),
        ]);

        if ($weather === null) {
            return 'The Open-Meteo API is unavailable. Tell the user the lookup failed rather than guessing.';
        }

        return json_encode([
            'location' => implode(', ', array_filter([$place['name'], $place['admin1'] ?? null, $place['country'] ?? null])),
            'timezone' => $weather['timezone'],
            'units' => $weather['current_units'],
            'current' => ['conditions' => $this->conditions($weather['current']['weather_code']), ...$weather['current']],
            'daily' => array_map(fn (string $date, int|string $index): array => [
                'date' => $date,
                'conditions' => $this->conditions($weather['daily']['weather_code'][$index]),
                'high' => $weather['daily']['temperature_2m_max'][$index],
                'low' => $weather['daily']['temperature_2m_min'][$index],
                'precipitation_chance' => $weather['daily']['precipitation_probability_max'][$index],
            ], $weather['daily']['time'], array_keys($weather['daily']['time'])),
        ], JSON_THROW_ON_ERROR);
    }

    /**
     * Get the tool's schema definition.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'city' => $schema->string()
                ->description('The city to look up, such as "Lisbon" or "Austin, Texas".')
                ->required(),

            'units' => $schema->string()
                ->description('Metric reports Celsius and km/h, imperial reports Fahrenheit and mph.')
                ->enum(['metric', 'imperial'])
                ->default('metric'),

            'days' => $schema->integer()
                ->description('Days of forecast to return, including today.')
                ->min(1)->max(7)->default(3),
        ];
    }

    /**
     * Describe a WMO weather code.
     */
    protected function conditions(?int $code): string
    {
        return static::CONDITIONS[$code] ?? 'Unknown';
    }

    /**
     * Call Open-Meteo, returning null when the API is unavailable.
     *
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>|null
     */
    protected function get(string $url, array $query): ?array
    {
        $response = Http::acceptJson()->timeout(10)->get($url, $query);

        return $response->successful() ? $response->json() : null;
    }
}
