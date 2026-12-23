<?php

namespace Database\Factories;

use App\Models\EditorialProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EditorialProfile>
 */
class EditorialProfileFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->publisher(),
            'publisher_brand' => fake()->company().' Press',
            'default_language' => 'es',
            'alt_text_guidelines' => 'Descripciones concisas menores a 150 caracteres; descripciones largas para gráficos complejos.',
            'footnotes_policy' => 'Notas emergentes EPUB 3 con epub:type="noteref" y retorno bidireccional.',
            'custom_css_path' => null,
            'typography_settings' => [
                'font_family' => 'Georgia, serif',
                'base_font_size' => '1rem',
                'line_height' => '1.6',
            ],
            'onix_publisher_code' => strtoupper(fake()->bothify('PUB-####')),
        ];
    }
}
