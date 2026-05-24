import java.util.*;
public class test {

    public static void main(String[] args) {
        double num;
        Scanner scanner = new Scanner (System.in);
        System.out.println("Enter a number to check:");
        num = scanner.nextDouble();

        if(num % 2 == 0){
            System.out.println("This is an even number" );
        } else {
            System.out.println("This is an odd number");
        }
    }
}