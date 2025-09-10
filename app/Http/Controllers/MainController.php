<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class MainController extends Controller
{
    /**
     * Vai para a home page.
     * @return View
     */
    public function home(): View
    {
        return view('home');
    }

    /**
     * Gera exercícios e retorna para a view.
     * @param Request $request
     * @return View
     */
    public function generateExercises(Request $request): View
    {
        // Form validation
        $request->validate([
            'check_sum' => 'required_without_all:check_subtraction,check_multiplication,check_division',
            'check_subtraction' => 'required_without_all:check_sum,check_multiplication,check_division',
            'check_multiplication' => 'required_without_all:check_sum,check_subtraction,check_division',
            'check_division' => 'required_without_all:check_sum,check_subtraction,check_multiplication',
            'number_one' => 'required|integer|min:0|max:999|lt:number_two',
            'number_two' => 'required|integer|min:0|max:999',
            'number_exercises' => 'required|integer|min:5|max:50'
        ]);

        // Get selected operations
        $operations = [];
        $operations[] = $request->check_sum ? 'sum' : '';
        $operations[] = $request->check_subtraction ? 'subtraction' : '';
        $operations[] = $request->check_multiplication ? 'multiplication' : '';
        $operations[] = $request->check_division ? 'division' : '';

        // Remove empty operations
        foreach ($operations as $key => $value) {
            if ($value == '') {
                unset($operations[$key]);
            }
        }

        // Reindex array
        $operations = array_values($operations);

        // Get numbers (min and max)
        $min = $request->number_one;
        $max = $request->number_two;

        // Get number of exercises
        $number_exercises = $request->number_exercises;

        // Generate exercises
        $exercises = [];
        for ($i = 1; $i <= $number_exercises; $i++) {
            $exercises[] = $this->generateExercise($i, $operations, $min, $max);
        }

        // Place exercises in session ou session(['exercises' => $exercises])
        $request->session()->put('exercises', $exercises);

        return view('operations', ['exercises' => $exercises]);
    }

    public function printExercises()
    {
        // Check if exercises are in session
        if (!session()->has('exercises')) {
            return redirect()->route('home');
        }
        $exercises = session('exercises');
        echo '<pre>';
        echo '<h1>Exercícios de Matemática (' . env('APP_NAME') . ')</h1>';
        echo '<hr>';
        foreach ($exercises as $exercise) {
            echo '<h2><small>' . str_pad($exercise['exercise_number'], 2, '0', STR_PAD_LEFT) . ' >> </small>' . $exercise['exercise'] . '</h2>';;
        }

        // Solutions
        echo '<hr>';
        echo '<small>Soluções</small></br>';
        foreach ($exercises as $exercise) {
            echo '<small>' . str_pad($exercise['exercise_number'], 2, '0', STR_PAD_LEFT) . ' >> ' . $exercise['solution'] . '</small></br>';
        }

        echo '</pre>';
    }

    public function exportExercises()
    {
        echo "Exportar exercícios para um arquivo de texto";
    }

    /**
     * Gera um exercício.
     * @param $index
     * @param $operations
     * @param $min
     * @param $max
     * @return array
     */
    private function generateExercise($index, $operations, $min, $max): array
    {
        $operation = $operations[array_rand($operations)];
        $numer1 = rand($min, $max);
        $numer2 = rand($min, $max);

        $exercise = '';
        $solution = '';

        switch ($operation) {
            case 'sum':
                $exercise = "$numer1 + $numer2 =";
                $solution = $numer1 + $numer2;
                break;
            case 'subtraction':
                $exercise = "$numer1 - $numer2 =";
                $solution = $numer1 - $numer2;
                break;
            case 'multiplication':
                $exercise = "$numer1 X $numer2 =";
                $solution = $numer1 * $numer2;
                break;
            case 'division':
                // Ensure no division by zero and integer result
                if ($numer2 == 0) {
                    $numer2 = 1;
                }
                $exercise = "$numer1 : $numer2 =";
                $solution = $numer1 / $numer2;
                break;
        }

        // If $solution is a float number, round it to 2 decimal places
        if (is_float($solution)) {
            $solution = round($solution, 2);
        }

        return [
            'operation' => $operation,
            'exercise_number' => $index,
            'exercise' => $exercise,
            'solution' => "$exercise $solution",
        ];
    }
}
