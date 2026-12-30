<?php
class TemplateParser {
    public static function parse($template, $parameters) {
        $components = [];
        
        foreach ($template['components'] as $comp) {
            $parsedComp = [
                'type' => $comp['type'],
                'text' => self::replacePlaceholders($comp['text'], $parameters)
            ];
            
            if ($comp['type'] === 'BUTTONS') {
                $parsedComp['buttons'] = array_map(function($btn) use ($parameters) {
                    return [
                        'type' => $btn['button_type'],
                        'text' => $btn['text'],
                        'url_example' => isset($btn['url_example']) ? 
                            self::replacePlaceholders($btn['url_example'], $parameters) : null,
                        'phone_number' => $btn['phone_number'] ?? null
                    ];
                }, $comp['buttons']);
            }
            
            $components[] = $parsedComp;
        }
        
        return [
            'id' => $template['id'],
            'name' => $template['name'],
            'components' => $components
        ];
    }
    
    private static function replacePlaceholders($text, $parameters) {
        foreach ($parameters as $key => $value) {
            $placeholder = "{{$key}}";
            $text = str_replace($placeholder, $value, $text);
        }
        return $text;
    }
}
