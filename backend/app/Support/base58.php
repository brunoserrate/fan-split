<?php

if (! function_exists('base58Decode')) {
    function base58Decode(string $input): string
    {
        $alphabet = '123456789ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz';
        $result = [0];
        $length = strlen($input);

        for ($i = 0; $i < $length; $i++) {
            $char = strpos($alphabet, $input[$i]);
            if ($char === false) {
                throw new \InvalidArgumentException('Invalid base58 character');
            }

            for ($j = 0; $j < count($result); $j++) {
                $result[$j] = $result[$j] * 58;
            }

            $result[0] += $char;

            $carry = 0;
            for ($j = 0; $j < count($result); $j++) {
                $result[$j] += $carry;
                $carry = $result[$j] >> 8;
                $result[$j] &= 0xff;
            }

            while ($carry) {
                $result[] = $carry & 0xff;
                $carry >>= 8;
            }
        }

        $result = array_reverse($result);

        foreach (str_split($input) as $char) {
            if ($char === '1') {
                array_unshift($result, 0);
            } else {
                break;
            }
        }

        return pack('C*', ...array_slice($result, 0));
    }
}
