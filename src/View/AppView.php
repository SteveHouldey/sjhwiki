<?php
declare(strict_types=1);

/**
 * CakePHP(tm) : Rapid Development Framework (https://cakephp.org)
 * Copyright (c) Cake Software Foundation, Inc. (https://cakefoundation.org)
 *
 * Licensed under The MIT License
 * Redistributions of files must retain the above copyright notice.
 *
 * @copyright Copyright (c) Cake Software Foundation, Inc. (https://cakefoundation.org)
 * @link      https://cakephp.org CakePHP(tm) Project
 * @since     3.0.0
 * @license   https://opensource.org/licenses/mit-license.php MIT License
 */
namespace App\View;

use Cake\View\View;

/**
 * Application View
 *
 * Your application's default view class
 *
 * @link https://book.cakephp.org/5/en/views.html#the-app-view
 */
class AppView extends View
{
    /**
     * Initialization hook method.
     *
     * Use this method to add common initialization code like adding helpers.
     *
     * e.g. `$this->addHelper('Html');`
     *
     * @return void
     */
    public function initialize(): void
    {
        $this->loadHelper('Form');
        $this->Form->setTemplates([
            'inputContainer' => '<div class="mb-3 {{containerClass}} {{type}}{{required}}">{{content}}</div>',
            'inputContainerError' => '<div class="mb-3 {{containerClass}} {{type}}{{required}}">{{content}}{{error}}</div>',
            'label' => '<label class="form-label"{{attrs}}>{{text}}</label>',
            'checkbox' => '<input type="checkbox" class="form-check-input" name="{{name}}" value="{{value}}"{{attrs}}>',
            'checkboxFormGroup' => '<div class="form-check">{{input}}<label class="form-check-label"{{attrs}}>{{text}}</label></div>',
            'checkboxWrapper' => '<div class="form-check mb-3">{{input}}{{label}}</div>',
            'button' => '<button class="btn btn-primary"{{attrs}}>{{text}}</button>',
            'error' => '<div class="invalid-feedback d-block">{{content}}</div>',
            'select' => '<select class="form-select" name="{{name}}"{{attrs}}>{{content}}</select>',
            'textarea' => '<textarea class="form-control" name="{{name}}"{{attrs}}>{{value}}</textarea>',
            'input' => '<input class="form-control" type="{{type}}" name="{{name}}"{{attrs}}>',
        ]);
    }
}
